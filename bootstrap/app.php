<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\CommunicationLog::class);
        $middleware->api(append: [\App\Http\Middleware\ApiHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api', 'api/*'));
        $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) {
            if ($request->is('api', 'api/*') && in_array((string)$e->getCode(), ['23000','23505'])) return response()->json(['error'=>['code'=>'conflict','message'=>'This conflicts with existing data.']],409);
        });
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            return response()->json(['error'=>['code'=>'validation_failed','message'=>'Some fields are missing or not valid.','details'=>$e->errors()]],422);
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, $request) {
            if ($request->is('api', 'api/*')) return response()->json(['error'=>['code'=>match($e->getStatusCode()){404=>'not_found',405=>'method_not_allowed',429=>'too_many_requests',default=>'request_failed'},'message'=>\Symfony\Component\HttpFoundation\Response::$statusTexts[$e->getStatusCode()] ?? 'Request failed']],$e->getStatusCode(),$e->getHeaders());
        });
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api', 'api/*') && !$e instanceof \Illuminate\Http\Exceptions\HttpResponseException) return response()->json(['error'=>['code'=>'server_error','message'=>'Something went wrong on the server.']],500);
        });
    })->create();

