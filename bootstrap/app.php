<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

// Sets up the app: where the routes are, the middleware, and how errors become JSON answers
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\CommunicationLog::class);
        // Behind a proxy (the frontend in Docker), the visitor's own address comes from X-Forwarded-For,
        // so the login limit counts each visitor. Set TRUSTED_PROXIES only when the API can be reached
        // through that proxy alone: anyone else could make up the header.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // every error under /api is JSON in the format of the API documentation: {"error": {"code", "message"}}
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api', 'api/*'));

        // MySQL refused a duplicate value, or a row that is still used elsewhere
        $exceptions->render(function (QueryException $e, $request) {
            if ($request->is('api', 'api/*') && in_array((string) $e->getCode(), ['23000', '23505'])) {
                return response()->json(['error' => ['code' => 'conflict', 'message' => 'This conflicts with existing data.']], 409);
            }
        });

        // request()->validate() failed
        $exceptions->render(function (ValidationException $e, $request) {
            return response()->json(['error' => [
                'code' => 'validation_failed',
                'message' => 'Some fields are missing or not valid.',
                'details' => $e->errors(),
            ]], 422);
        });

        // unknown address (404), wrong method (405), too many logins (429)
        $exceptions->render(function (HttpExceptionInterface $e, $request) {
            if ($request->is('api', 'api/*')) {
                $status = $e->getStatusCode();
                $code = match ($status) {
                    404 => 'not_found',
                    405 => 'method_not_allowed',
                    429 => 'too_many_requests',
                    default => 'request_failed',
                };
                return response()->json(['error' => ['code' => $code, 'message' => Response::$statusTexts[$status] ?? 'Request failed']], $status, $e->getHeaders());
            }
        });

        // anything else: no PHP error page, the details go to storage/logs/laravel.log
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api', 'api/*') && !$e instanceof HttpResponseException) {
                return response()->json(['error' => ['code' => 'server_error', 'message' => 'Something went wrong on the server.']], 500);
            }
        });
    })->create();
