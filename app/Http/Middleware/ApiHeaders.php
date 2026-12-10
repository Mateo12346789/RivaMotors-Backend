<?php
namespace App\Http\Middleware;
class ApiHeaders {
    public function handle($request, \Closure $next){
        $response=$next($request);
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Cache-Control','no-store');
        return $response;
    }
}
