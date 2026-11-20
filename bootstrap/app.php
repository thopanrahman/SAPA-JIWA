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
        // Di belakang reverse proxy yang mengakhiri TLS (mis. Render), Laravel
        // perlu mempercayai header X-Forwarded-* agar HTTPS dan cookie Secure
        // terdeteksi dengan benar. Kosongkan TRUSTED_PROXIES bila tidak memakai
        // reverse proxy, atau isi daftar IP proxy yang dipisahkan koma.
        $trustedProxies = env('TRUSTED_PROXIES');

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
            );
        }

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
    })->create();
