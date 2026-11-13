<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\StudentRegistrationService;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Registrasi mandiri siswa dengan NIS roster dan kode aktivasi kelas.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, StudentRegistrationService $registration): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nis' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'activation_code' => ['required', 'string', 'max:40'],
            'password' => PasswordRules::default(),
        ]);

        $user = $registration->register($validated);

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->put('auth.login_at', now()->getTimestamp());
        $request->session()->put('auth.last_activity', now()->getTimestamp());

        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Akun dibuat. Periksa email untuk verifikasi sebelum memakai aplikasi.');
    }
}
