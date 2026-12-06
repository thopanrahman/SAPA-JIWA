<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

        $user->sendEmailVerificationNotification();

        AuditLogger::log(
            'auth.registered',
            $user,
            'users',
            (string) $user->user_id,
            ['role' => $user->role],
        );

        return redirect()
            ->route('verification.notice')
            ->with('verification_email', $user->email)
            ->with(
                'status',
                'Akun dibuat. Buka tautan verifikasi yang kami kirim ke email Anda sebelum masuk.',
            );
    }
}
