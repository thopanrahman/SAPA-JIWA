<?php

namespace App\Services;

use App\Models\ActivationCode;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Pembuatan dan pencabutan kode aktivasi kelas.
 *
 * Aturan: satu kode aktif per kelas, berlaku tujuh hari, kuota = jumlah siswa
 * kelas yang belum punya akun saat kode dibuat. Kode baru mencabut kode aktif
 * sebelumnya. Plaintext hanya dikembalikan sekali untuk ditampilkan.
 */
class ActivationCodeService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * @return array{code: ActivationCode, plain: string}
     */
    public function generate(SchoolClass $class, User $counselor): array
    {
        return DB::transaction(function () use ($class, $counselor): array {
            // Kunci baris kelas agar dua permintaan bersamaan tidak membuat dua
            // kode aktif sekaligus.
            SchoolClass::whereKey($class->class_id)->lockForUpdate()->first();

            $quota = StudentRoster::query()
                ->where('class_id', $class->class_id)
                ->where('student_status', 'active')
                ->whereNull('user_id')
                ->count();

            if ($quota < 1) {
                throw ValidationException::withMessages([
                    'class_id' => 'Semua siswa aktif di kelas ini sudah memiliki akun.',
                ]);
            }

            ActivationCode::query()
                ->where('class_id', $class->class_id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revocation_reason' => 'Dicabut otomatis saat kode baru dibuat.',
                ]);

            $plain = $this->generatePlainCode();

            $code = new ActivationCode([
                'class_id' => $class->class_id,
                'created_by' => $counselor->user_id,
                'code_hash' => Hash::make($this->normalize($plain)),
                'max_uses' => $quota,
                'used_count' => 0,
                'revoked_at' => null,
                'revocation_reason' => null,
            ]);
            $code->created_at = now();
            $code->expires_at = now()->addDays((int) config('sapa.activation_code.ttl_days', 7));
            $code->save();

            AuditLogger::log(
                'activation_code.created',
                $counselor,
                'activation_codes',
                (string) $code->activation_code_id,
                ['class_id' => $class->class_id, 'max_uses' => $quota],
            );

            return ['code' => $code, 'plain' => $plain];
        });
    }

    public function revoke(ActivationCode $code, User $counselor, ?string $reason = null): void
    {
        if ($code->revoked_at !== null) {
            return;
        }

        $code->forceFill([
            'revoked_at' => now(),
            'revocation_reason' => $reason ?? 'Dicabut manual oleh Guru BK.',
        ])->save();

        AuditLogger::log(
            'activation_code.revoked',
            $counselor,
            'activation_codes',
            (string) $code->activation_code_id,
        );
    }

    /**
     * Cari kode aktif untuk kelas tertentu berdasarkan plaintext yang diketik.
     *
     * Hanya hash yang tersimpan, jadi pencocokan dilakukan dengan Hash::check.
     */
    public function findUsableCodeForClass(int $classId, string $plain): ?ActivationCode
    {
        $normalized = $this->normalize($plain);

        if ($normalized === '') {
            return null;
        }

        $candidates = ActivationCode::query()
            ->where('class_id', $classId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->get();

        return $candidates->first(
            fn (ActivationCode $code): bool => Hash::check($normalized, $code->code_hash),
        );
    }

    public function normalize(string $plain): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plain) ?? '');
    }

    private function generatePlainCode(): string
    {
        $length = max(8, (int) config('sapa.activation_code.length', 12));
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        // Kelompokkan 4 karakter agar mudah dibaca/diketik.
        return implode('-', str_split($code, 4));
    }
}
