<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

/**
 * Aturan password SAPA JIWA.
 *
 * Minimal 15 karakter tanpa komposisi wajib. Input di atas 72 byte ditolak
 * karena bcrypt memotong sisanya secara diam-diam (PRD bagian keamanan).
 */
class PasswordRules
{
    /**
     * @return array<int, mixed>
     */
    public static function default(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            Password::min((int) config('sapa.password.min_length', 15)),
            function (string $attribute, mixed $value, Closure $fail): void {
                $maxBytes = (int) config('sapa.password.max_bytes', 72);

                if (strlen((string) $value) > $maxBytes) {
                    $fail("Password tidak boleh melebihi {$maxBytes} byte.");
                }
            },
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
