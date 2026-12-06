<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar dan Content Security Policy (CSP) untuk respons web.
 *
 * CSP Tahap 1 telah menghapus `'unsafe-inline'` dari `script-src`: seluruh skrip
 * tema anti-flicker, pengendali dialog, konfirmasi formulir, dan fallback gambar
 * dimuat sebagai berkas JavaScript eksternal same-origin.
 *
 * CSP Tahap 2 mengeraskan kebijakan secara menyeluruh:
 * - `script-src 'self'`: `'unsafe-eval'` dihapus penuh setelah seluruh komponen
 *   Alpine.js dimigrasi ke build CSP resmi (`@alpinejs/csp`).
 * - `style-src 'self'`: `'unsafe-inline'` dan Google Fonts CDN dihapus penuh;
 *   seluruh gaya berpindah ke bundel CSS Vite dan manipulasi gaya dinamis
 *   (termasuk `x-show` dan `:style` objek Alpine.js) hanya melalui CSSOM.
 * - `font-src 'self' data:`: seluruh font (Plus Jakarta Sans, Space Grotesk,
 *   Nunito) disajikan secara self-hosted melalui Fontsource berlisensi OFL-1.1.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($request));

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function buildContentSecurityPolicy(Request $request): string
    {
        $scriptSources = ["'self'"];
        $styleSources = ["'self'"];
        $fontSources = ["'self'", 'data:'];
        $imgSources = ["'self'", 'data:', 'blob:'];
        $connectSources = ["'self'"];

        // Izinkan koneksi WebSocket Reverb sesuai origin permintaan dan konfigurasi server.
        $host = $request->getHost();
        if ($host !== '') {
            $wsScheme = $request->isSecure() ? 'wss' : 'ws';
            $connectSources[] = $wsScheme.'://'.$host;

            $reverbPort = (int) config('reverb.apps.apps.0.options.port', 0);
            if ($reverbPort > 0 && ! in_array($reverbPort, [80, 443], true)) {
                $connectSources[] = $wsScheme.'://'.$host.':'.$reverbPort;
            }
        }

        $reverbHost = (string) config('reverb.apps.apps.0.options.host', '');
        $reverbScheme = (string) config('reverb.apps.apps.0.options.scheme', 'https') === 'https' ? 'wss' : 'ws';
        $reverbPort = (int) config('reverb.apps.apps.0.options.port', 443);

        if ($reverbHost !== '' && ! in_array($reverbHost, ['0.0.0.0'], true)) {
            $connectSources[] = in_array($reverbPort, [80, 443], true)
                ? "{$reverbScheme}://{$reverbHost}"
                : "{$reverbScheme}://{$reverbHost}:{$reverbPort}";
        }

        // Saat mode pengembangan dengan Vite dev server (public/hot), izinkan HMR lokal.
        if (! app()->isProduction() && is_file(public_path('hot'))) {
            $hotUrl = trim((string) @file_get_contents(public_path('hot')));
            if ($hotUrl !== '') {
                $scriptSources[] = $hotUrl;
                $styleSources[] = $hotUrl;
                $connectSources[] = $hotUrl;
                $connectSources[] = preg_replace('/^http/', 'ws', $hotUrl) ?? $hotUrl;
            }
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            'script-src '.implode(' ', array_values(array_unique($scriptSources))),
            'style-src '.implode(' ', array_values(array_unique($styleSources))),
            'font-src '.implode(' ', array_values(array_unique($fontSources))),
            'img-src '.implode(' ', array_values(array_unique($imgSources))),
            'connect-src '.implode(' ', array_values(array_unique($connectSources))),
        ];

        if (app()->isProduction() && $request->isSecure()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
