<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Penulis audit log append-only dengan pencatatan IP dan User-Agent yang aman.
 *
 * Jangan pernah mengirim password, token, cookie, isi keluhan, atau isi chat
 * ke metadata. Metadata disanitasi ulang sebagai perlindungan berlapis.
 */
class AuditLogger
{
    private const FORBIDDEN_METADATA_KEYS = [
        'password',
        'passwd',
        'current_password',
        'password_confirmation',
        'token',
        'secret',
        'api_key',
        'cookie',
        'authorization',
        'content',
        'message_content',
        'complaint_content',
    ];

    /**
     * @param  array<string, mixed>  $metadata  metadata non-sensitif
     */
    public static function log(
        string $action,
        ?User $actor,
        ?string $targetType = null,
        ?string $targetId = null,
        array $metadata = [],
        string $result = 'success',
        ?Request $request = null,
    ): AuditLog {
        $httpRequest = $request ?? self::resolveHttpRequest();
        $ipAddress = self::resolveIpAddress($httpRequest);
        $userAgent = self::resolveUserAgent($httpRequest);
        $safeMetadata = self::sanitizeMetadata($metadata);

        return AuditLog::create([
            'actor_user_id' => $actor?->user_id,
            'action' => Str::limit(trim($action), 100, ''),
            'target_type' => $targetType !== null ? Str::limit(trim($targetType), 100, '') : null,
            'target_id' => $targetId !== null ? Str::limit(trim($targetId), 64, '') : null,
            'result' => Str::limit(trim($result), 50, ''),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
        ]);
    }

    private static function resolveHttpRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $candidate = app('request');

        if (! ($candidate instanceof Request)) {
            return null;
        }

        // Pada eksekusi Artisan CLI nyata (bukan HTTP request), jangan mencatat
        // IP loopback palsu dari default console request.
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        // Di dalam PHPUnit, perintah `$this->artisan(...)` tetap memiliki request
        // kosong tanpa header host HTTP nyata dari test request.
        if (app()->runningUnitTests() && $candidate->server('REMOTE_ADDR') === null && ! $candidate->headers->has('User-Agent')) {
            return null;
        }

        return $candidate;
    }

    private static function resolveIpAddress(?Request $request): ?string
    {
        if ($request === null) {
            return null;
        }

        // Request::ip() otomatis menghormati TRUSTED_PROXIES yang dikonfigurasi
        // pada bootstrap/app.php sehingga X-Forwarded-For tak tepercaya diabaikan.
        $ip = trim((string) $request->ip());

        if ($ip === '') {
            return null;
        }

        if ((bool) config('sapa.audit.mask_ip', false)) {
            $ip = self::maskIpAddress($ip);
        }

        return Str::limit($ip, 45, '');
    }

    private static function resolveUserAgent(?Request $request): ?string
    {
        if ($request === null) {
            return app()->runningInConsole() ? 'cli/artisan' : null;
        }

        $ua = $request->userAgent();

        if (! is_string($ua) || trim($ua) === '') {
            return null;
        }

        $sanitized = AlertSanitizer::sanitizeText($ua, 500);

        return $sanitized !== '' ? $sanitized : null;
    }

    private static function maskIpAddress(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0';

            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = @inet_pton($ip);
            if ($packed !== false && strlen($packed) === 16) {
                $masked = substr($packed, 0, 6).str_repeat("\0", 10);

                return (string) inet_ntop($masked);
            }
        }

        return $ip;
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private static function sanitizeMetadata(array $metadata): array
    {
        $clean = [];

        foreach ($metadata as $key => $value) {
            $keyStr = (string) $key;
            $lowerKey = strtolower($keyStr);

            if (in_array($lowerKey, self::FORBIDDEN_METADATA_KEYS, true)) {
                $clean[$keyStr] = '[DISENSOR]';

                continue;
            }

            if (is_array($value)) {
                $clean[$keyStr] = self::sanitizeMetadata($value);
            } elseif (is_string($value)) {
                $clean[$keyStr] = AlertSanitizer::sanitizeText($value, 500);
            } else {
                $clean[$keyStr] = $value;
            }
        }

        return $clean;
    }
}
