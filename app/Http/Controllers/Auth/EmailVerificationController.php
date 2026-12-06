<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Verifikasi email V2.
 *
 * Halaman dan tautan verifikasi dapat diakses tanpa login. Ini penting karena
 * pengguna yang belum terverifikasi memang belum boleh masuk. Tautan tetap
 * memakai signed URL Laravel dan hash email, sehingga tidak dapat dipalsukan.
 */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email', [
            'email' => $request->user()?->email
                ?? $request->session()->get('verification_email'),
        ]);
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::find($id);

        if ($user === null || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));

            AuditLogger::log('email.verified', $user, 'users', (string) $user->user_id);
        }

        if (Auth::check() && (int) Auth::id() === (int) $user->user_id) {
            return redirect()
                ->route('dashboard')
                ->with('status', 'Email berhasil diverifikasi.');
        }

        return redirect()
            ->route('login')
            ->with('status', 'Email berhasil diverifikasi. Silakan masuk dengan akun Anda.');
    }

    public function send(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) ($request->input('email') ?: $request->user()?->email))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user === null) {
            return back()
                ->with('verification_email', $validated['email'])
                ->withErrors([
                    'email' => 'Email tidak ditemukan. Periksa kembali alamat email yang Anda daftarkan.',
                ]);
        }

        if ($user->hasVerifiedEmail()) {
            return back()
                ->with('verification_email', $user->email)
                ->withErrors([
                    'email' => 'Email tersebut sudah terverifikasi. Silakan masuk.',
                ]);
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim ulang email verifikasi.', [
                'user_id' => $user->user_id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);

            return back()
                ->with('verification_email', $user->email)
                ->withErrors([
                    'email' => 'Email verifikasi gagal dikirim saat ini. Silakan coba lagi beberapa saat lagi.',
                ]);
        }

        AuditLogger::log(
            'email.verification_resent',
            $user,
            'users',
            (string) $user->user_id,
        );

        return back()
            ->with('verification_email', $user->email)
            ->with('status', 'Tautan verifikasi baru sudah dikirim. Periksa kotak masuk dan folder spam.');
    }
}
