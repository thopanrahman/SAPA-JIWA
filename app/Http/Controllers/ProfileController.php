<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Profil akun untuk kedua role V2.
 *
 * Halaman ini hanya untuk akun sendiri: tidak ada parameter pengguna pada
 * route. Role, status akun, dan status verifikasi bukan bagian dari formulir
 * dan ditolak secara eksplisit.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.edit', [
            'user' => $this->profileUser($request),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $this->profileUser($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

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
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'phone_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            // Identitas yang tidak boleh diubah dari halaman profil.
            'role' => ['prohibited'],
            'nip' => ['prohibited'],
            'is_active' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'nis' => ['prohibited'],
            'student_name' => ['prohibited'],
            'class_id' => ['prohibited'],
            'academic_year' => ['prohibited'],
        ]);

        $emailChanged = $user->email !== $validated['email'];
        $changed = [];

        if ($emailChanged) {
            $changed[] = 'email';

            // Email baru wajib diverifikasi ulang lewat tautan Laravel.
            $user->forceFill([
                'email' => $validated['email'],
                'email_verified_at' => null,
            ]);
        }

        if ($user->name !== trim($validated['name'])) {
            $changed[] = 'name';
            $user->name = trim($validated['name']);
        }

        $phone = $validated['phone_number'] ?? null;

        if ($user->phone_number !== $phone) {
            $changed[] = 'phone_number';
            $user->forceFill(['phone_number' => $phone]);
        }

        if ($changed === []) {
            return redirect()
                ->route('profile.show')
                ->with('status', 'Tidak ada perubahan pada profil.');
        }

        $user->save();

        $sensitiveEmailChange = in_array('email', $changed, true);

        AuditLogger::log(
            $sensitiveEmailChange ? 'profile.email_changed' : 'profile.updated',
            $user,
            'users',
            (string) $user->user_id,
            ['fields' => $changed],
        );

        if ($sensitiveEmailChange) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim email verifikasi setelah perubahan email profil.', [
                    'user_id' => $user->user_id,
                    'mailer' => config('mail.default'),
                    'exception' => $exception::class,
                ]);

                return redirect()
                    ->route('verification.notice')
                    ->with('verification_email', $user->email)
                    ->withErrors([
                        'email' => 'Email diperbarui dan membutuhkan verifikasi ulang, tetapi email verifikasi gagal dikirim saat ini. Silakan kirim ulang dari halaman ini.',
                    ]);
            }

            return redirect()
                ->route('verification.notice')
                ->with('verification_email', $user->email)
                ->with('status', 'Email diperbarui. Verifikasi email baru sebelum memakai aplikasi kembali.');
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    private function profileUser(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('roster.schoolClass');
    }
}
