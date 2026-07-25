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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
