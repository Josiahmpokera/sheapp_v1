<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'tenant' => \App\Http\Middleware\TenantContextMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always return JSON for API routes (and when client expects JSON)
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $statusCode = 500;
            $message = 'Server error.';

            if ($e instanceof ValidationException) {
                $statusCode = 422;
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], $statusCode);
            }

            if ($e instanceof NotFoundHttpException) {
                $statusCode = 404;
                $message = 'Not found.';
            } elseif ($e instanceof HttpException) {
                $statusCode = $e->getStatusCode();
                $message = $e->getMessage() ?: 'Error.';
                if ($statusCode === 405) {
                    $message = 'Method not allowed. Check the API documentation for the correct HTTP method.';
                }
            } elseif ($e instanceof \Illuminate\Auth\AuthenticationException) {
                $statusCode = 401;
                $message = 'Unauthenticated.';
            }

            return response()->json([
                'message' => $message,
            ], $statusCode);
        });
    })->create();
