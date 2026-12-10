<?php
namespace App\Http\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class CommunicationLog {
    public function handle($request, \Closure $next){
        $request->attributes->set('communication_started', microtime(true));
        $request->attributes->set('request_id', (string) Str::uuid());
        $response=$next($request);
        if($request->is('api','api/*')) {
            $response->headers->set('X-Request-ID',$request->attributes->get('request_id'));
            $response->headers->set('Access-Control-Allow-Origin','*');
            $response->headers->set('Cache-Control','no-store');
            $response->headers->set('X-Content-Type-Options','nosniff');
        }
        return $response;
    }
    public function terminate($request,$response){
        if(!$request->is('api','api/*')) return;
        // Deliberately exclude bodies, tokens, cookies, query values and payment data.
        Log::channel('communication')->info('api_request',[
            'request_id'=>$request->attributes->get('request_id'),
            'method'=>$request->method(), 'route'=>$request->route()?->uri() ?? 'unmatched',
            'status'=>$response->getStatusCode(),
            'duration_ms'=>round((microtime(true)-$request->attributes->get('communication_started',microtime(true)))*1000,2),
            'actor_id'=>$request->attributes->get('actor_id'),
        ]);
    }
}
