<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Ganti password, termasuk kewajiban Guru BK mengganti password awal.
 */
class PasswordChangeController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [...PasswordRules::default(), 'different:current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        // Sesi lain harus berakhir; sesi saat ini dirotasi ulang.
        DB::table('sessions')
            ->where('user_id', $user->user_id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $request->session()->regenerate();

        AuditLogger::log('password.changed', $user, 'users', (string) $user->user_id);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
