<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SellerApprovedMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render.com terminates SSL at the proxy; trust X-Forwarded-Proto so Laravel
        // generates https:// URLs for all assets instead of http://.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role'             => RoleMiddleware::class,
            'seller.approved'  => SellerApprovedMiddleware::class,
        ]);

        $middleware->statefulApi();

        // PayMongo webhook must not be CSRF-verified (external POST from PayMongo servers)
        $middleware->validateCsrfTokens(except: [
            'webhooks/paymongo',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Log every HTTP 500 with full trace so Render's stderr shows the real cause.
        $exceptions->report(function (\Throwable $e) {
            if (! ($e instanceof \Illuminate\Validation\ValidationException)
                && ! ($e instanceof \Illuminate\Auth\AuthenticationException)
                && ! ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException)) {
                \Illuminate\Support\Facades\Log::error(
                    class_basename($e) . ': ' . $e->getMessage(),
                    ['file' => $e->getFile(), 'line' => $e->getLine(),
                     'trace' => implode("\n", array_slice(explode("\n", $e->getTraceAsString()), 0, 12))]
                );
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
