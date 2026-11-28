<?php

use App\Http\Middleware\AuthenticateGuard;
use App\Http\Middleware\EnsureBillingApiKey;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackDeviceSession;
use App\Support\PanelRedirector;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the TLS-terminating proxy/tunnel (ngrok, Cloudflare, load balancer)
        // so Laravel reads the original scheme from X-Forwarded-* and treats the
        // request as HTTPS — needed for secure cookies and request()->isSecure().
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);

        // $middleware->web(SetLocale::class);
        $middleware->web(append: [
            SetLocale::class,
            TrackDeviceSession::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request): string => app(PanelRedirector::class)->loginUrlForRequest($request)
        );

        $middleware->redirectUsersTo(
            fn (Request $request): string => app(PanelRedirector::class)->dashboardUrlForAuthenticatedUser($request)
        );

        // Route middleware aliases
        $middleware->alias([
            // Portal guards: `auth.guard:student` authenticates against that
            // guard and makes it the default for the request; `auth.guest:…`
            // bounces an already-signed-in user away from its login pages.
            'auth.guard' => AuthenticateGuard::class,
            'auth.guest' => RedirectIfAuthenticated::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            // Static shared-key auth for the billing → LMS API (routes/api.php).
            'billing.key' => EnsureBillingApiKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer API routes with JSON (validation 422s, 401/403, 404, 500…)
        // regardless of the client's Accept header, so billing never gets an HTML
        // page or a redirect back to a login screen.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
