<?php

use App\Http\Middleware\EnforceSessionTimeout;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsurePrivacyConsented;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxy dibaca dari config/trustedproxy.php (berbasis TRUSTED_PROXIES)
        // agar kompatibel dengan `config:cache`, menolak wildcard '*', dan default
        // kosong ([]) sehingga header X-Forwarded-* dari klien langsung diabaikan.
        // Hanya 4 header proxy standar yang benar-benar diperlukan yang dipercaya.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO,
        );

        // Timeout sesi dan header keamanan untuk seluruh request web.
        $middleware->web(append: [
            EnforceSessionTimeout::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'password.changed' => EnsurePasswordChanged::class,
            'privacy.consent' => EnsurePrivacyConsented::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->reportable(function (\Throwable $exception): void {
            try {
                $request = app()->bound('request') ? app('request') : null;
                $httpRequest = $request instanceof Request ? $request : null;

                app(\App\Services\SystemAlertService::class)->reportException(
                    $exception,
                    $httpRequest,
                    $httpRequest?->user(),
                );
            } catch (\Throwable) {
                // Fail-safe: kegagalan pencatatan kendala tidak boleh memperburuk exception handler.
            }
        });
    })->create();
