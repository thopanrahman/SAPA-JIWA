<?php

$rawProxies = trim((string) env('TRUSTED_PROXIES', ''));

$proxies = [];

// Tolak wildcard '*'/'**' secara tegas; hanya izinkan IP/CIDR eksplisit
// (mis. 127.0.0.1 untuk reverse proxy lokal atau Cloudflare Quick Tunnel).
if ($rawProxies !== '') {
    $proxies = array_values(array_filter(
        array_map('trim', explode(',', $rawProxies)),
        static fn (string $entry): bool => $entry !== '' && $entry !== '*' && $entry !== '**',
    ));
}

return [
    /*
    |--------------------------------------------------------------------------
    | Daftar IP/CIDR Reverse Proxy Tepercaya
    |--------------------------------------------------------------------------
    |
    | Dibaca secara langsung oleh Illuminate\Http\Middleware\TrustProxies agar
    | tetap bekerja ketika `php artisan config:cache` aktif. Mengembalikan array
    | kosong ([]) saat tidak disetel sehingga header X-Forwarded-* dari klien
    | langsung diabaikan dan wildcard '*' tidak pernah diterima.
    |
    */
    'proxies' => $proxies,
];
