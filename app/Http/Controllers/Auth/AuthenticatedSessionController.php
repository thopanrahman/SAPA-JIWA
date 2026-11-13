<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginThrottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login dan logout semua role.
 *
 * Pesan kegagalan selalu generik agar tidak membocorkan keberadaan akun.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $throttle = LoginThrottle::for($credentials['email'], (string) $request->ip());

        if ($throttle->isLocked()) {
            $minutes = (int) ceil($throttle->lockedFor() / 60);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        if ($throttle->tooManyAttempts()) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if ($user !== null && ! $user->is_active) {
            $throttle->recordFailure();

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

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        $throttle->clear();

        // Cegah session fixation.
        $request->session()->regenerate();
        $request->session()->put('auth.login_at', now()->getTimestamp());
        $request->session()->put('auth.last_activity', now()->getTimestamp());

        /** @var User $user */
        $user = Auth::user();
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
