<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginThrottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login dan logout semua pengguna V2.
 *
 * Login hanya menerima email dan password. Role dibaca dari database dan
 * tidak pernah diambil dari input pengguna. Akun dengan email belum
 * terverifikasi tidak boleh masuk.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $throttle = LoginThrottle::for($credentials['email'], (string) $request->ip());

        if ($throttle->isLocked()) {
            $minutes = (int) ceil($throttle->lockedFor() / 60);

            AuditLogger::log(
                'auth.lockout',
                null,
                'users',
                null,
                [
                    'email_hash' => substr(hash('sha256', $credentials['email']), 0, 16),
                    'lock_minutes' => $minutes,
                ],
                'denied',
                $request,
            );

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        if ($throttle->tooManyAttempts()) {
            AuditLogger::log(
                'auth.lockout',
                null,
                'users',
                null,
                [
                    'email_hash' => substr(hash('sha256', $credentials['email']), 0, 16),
                    'reason' => 'rate_limited',
                ],
                'denied',
                $request,
            );

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if ($user !== null && ! $user->is_active) {
            $throttle->recordFailure();

            AuditLogger::log(
                'auth.login_failed',
                $user,
                'users',
                (string) $user->user_id,
                ['reason' => 'inactive_account'],
                'failed',
                $request,
            );

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        $authenticated = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ]);

        if (! $authenticated) {
            $throttle->hit();
            $throttle->recordFailure();

            AuditLogger::log(
                'auth.login_failed',
                $user,
                'users',
                $user ? (string) $user->user_id : null,
                [
                    'email_hash' => substr(hash('sha256', $credentials['email']), 0, 16),
                    'reason' => 'invalid_credentials',
                ],
                'failed',
                $request,
            );

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->hasVerifiedEmail()) {
            $throttle->clear();

            AuditLogger::log(
                'auth.login_failed',
                $user,
                'users',
                (string) $user->user_id,
                ['reason' => 'email_unverified'],
                'denied',
                $request,
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('verification.notice')
                ->with('verification_email', $user->email)
                ->withErrors([
                    'email' => 'Email Anda belum diverifikasi. Buka tautan verifikasi atau kirim ulang dari halaman ini.',
                ]);
        }

        $throttle->clear();

        // Cegah session fixation.
        $request->session()->regenerate();
        $request->session()->put('auth.login_at', now()->getTimestamp());
        $request->session()->put('auth.last_activity', now()->getTimestamp());

        $user->forceFill(['last_seen_at' => now()])->save();

        AuditLogger::log('auth.login', $user, 'users', (string) $user->user_id);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            AuditLogger::log('auth.logout', $user, 'users', (string) $user->user_id);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }
}
