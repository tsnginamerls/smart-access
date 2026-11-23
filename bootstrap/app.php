<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureSellerAcceptedTerms;
use App\Http\Middleware\MaintenanceModeMiddleware;
use App\Http\Middleware\NotRiderMiddleware;
use App\Http\Middleware\RiderMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SellerApprovedMiddleware;
use App\Http\Middleware\SetLocale;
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
            'rider'            => RiderMiddleware::class,
            'not_rider'        => NotRiderMiddleware::class,
            'seller.terms'     => EnsureSellerAcceptedTerms::class,
        ]);

        $middleware->statefulApi();

        // Session-based UI locale (Bisaya by default) — web only, not the API.
        // Maintenance mode runs after locale so its page still respects the
        // buyer's chosen language, and web-only for the same reason as
        // above: the API is a separate token-based surface.
        // EnsureAccountIsActive signs a suspended/banned account out on its
        // next page load (account management, see AccountModeration).
        $middleware->web(append: [SetLocale::class, MaintenanceModeMiddleware::class, EnsureAccountIsActive::class]);

        $middleware->append(SecurityHeaders::class);

        // PayMongo webhook must not be CSRF-verified (external POST from PayMongo servers)
        $middleware->validateCsrfTokens(except: [
            'webhooks/paymongo',
            '__diag/upload-test',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Log ALL errors to stderr so they always appear in Render's log viewer,
        // regardless of which LOG_CHANNEL the environment specifies.
        $exceptions->report(function (\Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException) {
                return; // these are normal user-flow events, not errors
            }
            $code = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException
                ? $e->getStatusCode() : 0;
            // Only log non-4xx HTTP exceptions (we want 500s, not 404s or 403s)
            if ($code >= 400 && $code < 500) {
                return;
            }
            \Illuminate\Support\Facades\Log::channel('stderr')->error(
                '[' . get_class($e) . '] ' . $e->getMessage(),
                ['file' => $e->getFile(), 'line' => $e->getLine(),
                 'trace' => implode("\n", array_slice(explode("\n", $e->getTraceAsString()), 0, 15))]
            );
        });

        // A registration over the size limit: back to the form with a clear
        // message (this runs before the session starts, hence the query flag).
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->is('register', 'register/seller')) {
                return redirect()->to('/' . $request->path() . '?upload=too_large');
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
