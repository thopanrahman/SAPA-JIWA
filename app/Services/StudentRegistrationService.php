<?php

namespace App\Services;

use App\Models\ActivationCode;
use App\Models\ActivationCodeUsage;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registrasi mandiri siswa memakai NIS roster dan kode aktivasi kelas.
 *
 * Seluruh langkah berjalan dalam satu transaksi dengan row lock pada roster dan
 * kode aktivasi agar kuota tidak terlampaui oleh pendaftaran bersamaan.
 */
class StudentRegistrationService
{
    public function __construct(private readonly ActivationCodeService $activationCodes) {}

    /**
     * @param  array{nis: string, name: string, email: string, password: string, activation_code: string}  $data
     *
     * @throws ValidationException
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $roster = StudentRoster::query()
                ->where('nis', trim($data['nis']))
                ->lockForUpdate()
                ->first();

            // Pesan sengaja generik agar tidak membocorkan keberadaan NIS.
            if ($roster === null || $roster->student_status !== 'active' || $roster->user_id !== null) {
                throw ValidationException::withMessages([
                    'nis' => 'NIS tidak dapat didaftarkan. Periksa kembali data Anda atau hubungi Guru BK.',
                ]);
            }

            $email = strtolower(trim($data['email']));

            if (User::where('email', $email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah digunakan akun lain.',
                ]);
            }

            $code = $this->activationCodes->findUsableCodeForClass(
                $roster->class_id,
                $data['activation_code'],
            );

            if ($code === null) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kode aktivasi tidak valid atau sudah tidak berlaku.',
                ]);
            }

            $code = ActivationCode::query()->whereKey($code->activation_code_id)->lockForUpdate()->first();

            if ($code->used_count >= $code->max_uses) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kuota kode aktivasi sudah habis. Hubungi Guru BK untuk kode baru.',
                ]);
            }

            $user = User::create([
                'name' => trim($data['name']),
                'email' => $email,
                'password' => $data['password'],
                'role' => User::ROLE_STUDENT,
                'email_verified_at' => null,
                'must_change_password' => false,
                'is_active' => true,
            ]);

            $roster->forceFill(['user_id' => $user->user_id])->save();
            $code->increment('used_count');

            $usage = new ActivationCodeUsage([
                'activation_code_id' => $code->activation_code_id,
                'student_roster_id' => $roster->student_roster_id,
            ]);
            $usage->registered_at = now();
            $usage->save();

            AuditLogger::log(
                'student.registered',
                $user,
                'users',
                (string) $user->user_id,
                ['class_id' => $roster->class_id, 'activation_code_id' => $code->activation_code_id],
            );

            return $user;
        });
    }
}
