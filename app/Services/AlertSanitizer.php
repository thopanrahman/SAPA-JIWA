<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Sanitasi pesan error dan teks laporan kendala agar tidak membocorkan
 * kredensial, token, session ID, query SQL sensitif, atau isi konseling.
 */
class AlertSanitizer
{
    /**
     * Pola pasangan key=value / key: value untuk rahasia umum yang wajib disensor.
     */
    private const KEY_VALUE_SECRET_PATTERN = '/(?i)\b(password|passwd|pwd|pgpassword|db_password|app_key|secret|api[_-]?key|access[_-]?token|refresh[_-]?token|reverb_app_secret|mail_password|session[_-]?id|xsrf-token|laravel_session|cookie|authorization)\b\s*[:=]\s*("[^"]*"|\'[^\']*\'|[^\s,;&}]+)/';

    /**
     * Membersihkan teks umum dari rahasia dan memangkas panjangnya secara aman.
     */
    public static function sanitizeText(string $text, int $maxLength = 1500): string
    {
        $clean = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '');

        if ($clean === '') {
            return '';
        }

        // 1. Header Authorization & token Bearer/Basic/JWT lebih dulu agar tidak terpotong oleh regex key=value.
        $clean = preg_replace('/(?i)\bAuthorization\s*:\s*(?:Bearer|Basic|Token)\s+\S+/', 'Authorization: [DISENSOR]', $clean) ?? $clean;
        $clean = preg_replace('/(?i)\bBearer\s+[A-Za-z0-9\-._~+\/]+=*/', 'Bearer [DISENSOR]', $clean) ?? $clean;
        $clean = preg_replace('/\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/', '[JWT_DISENSOR]', $clean) ?? $clean;

        // 2. Header Cookie (termasuk beberapa pasangan cookie dalam satu baris).
        $clean = preg_replace('/(?i)\bCookie\s*:\s*[^|\r\n]+/', 'Cookie: [DISENSOR]', $clean) ?? $clean;

        // 3. Laravel APP_KEY base64:... & kredensial URI (mis. postgres://user:pass@host).
        $clean = preg_replace('/\bbase64:[A-Za-z0-9+\/=]{16,}/', 'base64:[DISENSOR]', $clean) ?? $clean;
        $clean = preg_replace('/([a-zA-Z][a-zA-Z0-9+.-]*:\/\/[^:\s\/]+:)([^@\s\/]+)(@)/', '$1[DISENSOR]$3', $clean) ?? $clean;

        // 4. Pasangan key=value atau key: value untuk password/token/secret/session.
        $clean = preg_replace(self::KEY_VALUE_SECRET_PATTERN, '$1=[DISENSOR]', $clean) ?? $clean;

        // 5. Parameter query SQL Laravel yang berpotensi memuat isi keluhan/pesan.
        $clean = preg_replace('/\(Connection:\s*[^,]+,\s*SQL:\s*.*\)$/s', '[query SQL disembunyikan]', $clean) ?? $clean;
        $clean = preg_replace('/\(SQL:\s*.*\)$/s', '[query SQL disembunyikan]', $clean) ?? $clean;

        // 6. Cegah kebocoran path penuh sistem operasi Windows/Linux yang memuat username.
        $clean = preg_replace('/[A-Za-z]:\\\\Users\\\\[^\\\\\s]+/i', '<USER_DIR>', $clean) ?? $clean;

        return Str::limit($clean, $maxLength, '...');
    }

    /**
     * Menyusun deskripsi teknis aman untuk exception otomatis.
     *
     * Pada modul konseling/percakapan (complaints, messages, attachments),
     * pesan mentah exception tidak pernah disalin langsung untuk mencegah
     * kebocoran isi pesan siswa secara tidak sengaja.
     */
    public static function safeExceptionDescription(
        string $exceptionClass,
        string $rawMessage,
        string $category,
        string $featureName,
        bool $isSensitiveCounselingRoute,
    ): string {
        $shortClass = class_basename($exceptionClass);

        if ($isSensitiveCounselingRoute) {
            return sprintf(
                'Terjadi kegagalan teknis (%s) pada modul %s. Detail mentah exception disensor otomatis demi menjaga privasi komunikasi konseling; periksa referensi log teknis di server.',
                $shortClass,
                $featureName,
            );
        }

        $sanitized = self::sanitizeText($rawMessage, 600);

        if ($sanitized === '') {
            return sprintf('Terjadi pengecualian %s pada modul %s.', $shortClass, $featureName);
        }

        return sprintf('%s: %s', $shortClass, $sanitized);
    }

    /**
     * Mengambil hanya path URL tanpa query string (mencegah token query ikut tersimpan).
     */
    public static function sanitizePath(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $path = parse_url(trim($url), PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        return Str::limit($path, 120, '');
    }
}
