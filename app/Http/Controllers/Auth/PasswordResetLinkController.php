<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Permintaan tautan reset password melalui email.
 */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // Respons selalu sama, baik email terdaftar maupun tidak.
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email reset password.', [
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Layanan pengiriman email sedang mengalami kendala. Silakan coba lagi beberapa saat lagi.',
                ]);
        }

        return back()->with(
            'status',
            'Jika email terdaftar, tautan reset password sudah dikirim. Periksa kotak masuk Anda.',
        );
    }
}
