<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifikasi penanganan HTTPS di balik reverse proxy loopback lokal (mis.
 * Cloudflare Quick Tunnel `cloudflared tunnel --url http://127.0.0.1:8000`):
 * - Hanya koneksi dari loopback eksplisit `127.0.0.1` yang dipercaya.
 * - URL CSS, JS Vite, theme-init, dan favicon dihasilkan sebagai HTTPS.
 * - Kebijakan CSP ketat (`script-src 'self'`, `style-src 'self'`) tetap utuh.
 * - Klien non-loopback tidak dapat memalsukan `X-Forwarded-Proto`/`X-Forwarded-For`.
 * - Akses langsung via localhost / 127.0.0.1 tetap bekerja normal.
 */
class TrustedProxyHttpsAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_cloudflare_tunnel_loopback_menghasilkan_url_asset_https_dengan_csp_ketat(): void
    {
        config()->set('trustedproxy.proxies', ['127.0.0.1']);

        $tunnelHost = 'place-incredible-thousands-perhaps.trycloudflare.com';

        foreach ([route('home', [], false), route('login', [], false)] as $path) {
            $response = $this->withServerVariables([
                'REMOTE_ADDR' => '127.0.0.1',
                'SERVER_PORT' => 8000,
                'HTTP_X_FORWARDED_PROTO' => 'https',
                'HTTP_X_FORWARDED_FOR' => '198.51.100.24',
            ])->get("http://{$tunnelHost}{$path}");

            $response->assertOk();

            $this->assertTrue(request()->isSecure(), "Request {$path} melalui tunnel HTTPS wajib dikenali sebagai secure.");
            $this->assertSame('198.51.100.24', request()->ip());

            $html = (string) $response->getContent();

            // Seluruh aset Vite (CSS & JS) dan favicon wajib memakai HTTPS pada host tunnel.
            $this->assertStringContainsString("https://{$tunnelHost}/build/assets/", $html);
            $this->assertStringContainsString("https://{$tunnelHost}/favicon.png", $html);
            $this->assertStringNotContainsString("http://{$tunnelHost}/", $html);

            if ($path === '/') {
                $this->assertStringContainsString("https://{$tunnelHost}/assets/js/theme-init.js", $html);
            }

            // CSP ketat tetap aktif tanpa 'unsafe-inline' maupun 'unsafe-eval'.
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self'", $csp);
            $this->assertStringContainsString("style-src 'self'", $csp);
            $this->assertStringContainsString("img-src 'self' data: blob:", $csp);
            $this->assertStringNotContainsString("'unsafe-inline'", $csp);
            $this->assertStringNotContainsString("'unsafe-eval'", $csp);
            $this->assertStringContainsString("wss://{$tunnelHost}", $csp);
        }
    }

    public function test_klien_non_loopback_tidak_dapat_memalsukan_header_proxy_saat_hanya_loopback_dipercaya(): void
    {
        config()->set('trustedproxy.proxies', ['127.0.0.1']);

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '192.168.1.99',
            'SERVER_PORT' => 8000,
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77',
            'HTTP_X_FORWARDED_HOST' => 'spoofed.example.test',
        ])->get('http://192.168.1.10:8000/login');

        $response->assertOk();
        $this->assertFalse(request()->isSecure());
        $this->assertSame('192.168.1.99', request()->ip());
        $this->assertStringNotContainsString('spoofed.example.test', (string) $response->getContent());
    }

    public function test_akses_langsung_melalui_localhost_dan_loopback_http_tetap_berfungsi(): void
    {
        config()->set('trustedproxy.proxies', ['127.0.0.1']);

        $localhostResponse = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_PORT' => 8000,
        ])->get('http://localhost:8000/login');

        $localhostResponse->assertOk();
        $this->assertFalse(request()->isSecure());
        $this->assertStringContainsString('http://localhost:8000/build/assets/', (string) $localhostResponse->getContent());
        $this->assertStringContainsString('http://localhost:8000/favicon.png', (string) $localhostResponse->getContent());

        $loopbackResponse = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_PORT' => 8000,
        ])->get('http://127.0.0.1:8000/');

        $loopbackResponse->assertOk();
        $this->assertFalse(request()->isSecure());
        $this->assertStringContainsString('http://127.0.0.1:8000/build/assets/', (string) $loopbackResponse->getContent());
    }

    public function test_konfigurasi_trustedproxy_menolak_wildcard_dan_mempertahankan_default_kosong(): void
    {
        $original = getenv('TRUSTED_PROXIES');

        try {
            putenv('TRUSTED_PROXIES=*');
            $_ENV['TRUSTED_PROXIES'] = '*';
            $_SERVER['TRUSTED_PROXIES'] = '*';
            $wildcardLoaded = require config_path('trustedproxy.php');
            $this->assertSame([], $wildcardLoaded['proxies']);

            putenv('TRUSTED_PROXIES=127.0.0.1, *');
            $_ENV['TRUSTED_PROXIES'] = '127.0.0.1, *';
            $_SERVER['TRUSTED_PROXIES'] = '127.0.0.1, *';
            $mixedLoaded = require config_path('trustedproxy.php');
            $this->assertSame(['127.0.0.1'], $mixedLoaded['proxies']);

            putenv('TRUSTED_PROXIES=');
            $_ENV['TRUSTED_PROXIES'] = '';
            $_SERVER['TRUSTED_PROXIES'] = '';
            $emptyLoaded = require config_path('trustedproxy.php');
            $this->assertSame([], $emptyLoaded['proxies']);
        } finally {
            if ($original === false) {
                putenv('TRUSTED_PROXIES');
                unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
            } else {
                putenv('TRUSTED_PROXIES='.$original);
                $_ENV['TRUSTED_PROXIES'] = $original;
                $_SERVER['TRUSTED_PROXIES'] = $original;
            }
        }
    }
}
