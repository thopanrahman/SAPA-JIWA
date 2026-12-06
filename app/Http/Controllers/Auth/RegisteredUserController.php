<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Registrasi mandiri SAPA JIWA V2.
 *
 * Pengguna memilih role `student` atau `teacher`. Role hanya identitas:
 * tidak ada hak istimewa yang melekat pada salah satu role. Akun dibuat
 * dalam keadaan belum terverifikasi dan pengguna tidak langsung masuk.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'role' => ['required', Rule::in([User::ROLE_STUDENT, User::ROLE_TEACHER])],
            'password' => PasswordRules::default(),
        ]);

        $user = DB::transaction(fn (): User => User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
            'email_verified_at' => null,
            'must_change_password' => false,
            'is_active' => true,
        ]));

        AuditLogger::log(
            'auth.registered',
            $user,
            'users',
            (string) $user->user_id,
            ['role' => $user->role],
        );

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi saat registrasi.', [
                'user_id' => $user->user_id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);

            return redirect()
                ->route('verification.notice')
                ->with('verification_email', $user->email)
                ->withErrors([
                    'email' => 'Akun berhasil dibuat dan masih menunggu verifikasi, tetapi email verifikasi gagal dikirim saat ini. Silakan coba kirim ulang tautan verifikasi beberapa saat lagi.',
                ]);
        }

        return redirect()
            ->route('verification.notice')
            ->with('verification_email', $user->email)
            ->with(
                'status',
                'Akun dibuat. Buka tautan verifikasi yang kami kirim ke email Anda sebelum masuk.',
            );
    }
}
