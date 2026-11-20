<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Profil akun terpusat untuk ketiga role.
 *
 * Halaman ini hanya untuk akun sendiri: tidak ada parameter pengguna pada
 * route, sehingga tidak mungkin membuka profil orang lain dari sini.
 * NIS, nama resmi roster, kelas, tahun ajaran, NIP, role, dan status akun
 * bukan milik formulir ini dan ditolak secara eksplisit (`prohibited`).
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $this->profileUser($request);

        if ($user->isStudent()) {
            return view('profile.edit', [
                'user' => $user,
            ]);
        }

        // Guru BK menggunakan tampilan profil khusus dengan layout bk-dashboard
        if ($user->isCounselor()) {
            return view('guru-bk.profil', [
                'user' => $user,
            ]);
        }

        return view('profile.show', [
            'user' => $user,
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

        $rules = [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            // Identitas yang tidak boleh diubah dari halaman profil.
            'role' => ['prohibited'],
            'nip' => ['prohibited'],
            'is_active' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'nis' => ['prohibited'],
            'student_name' => ['prohibited'],
            'class_id' => ['prohibited'],
            'academic_year' => ['prohibited'],
        ];

        if ($user->isStudent()) {
            // Nama resmi siswa berasal dari roster sekolah.
            $rules['name'] = ['prohibited'];
            $rules['phone_number'] = ['prohibited'];
        } else {
            $rules['name'] = ['required', 'string', 'max:150'];
            $rules['phone_number'] = ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'];
        }

        $validated = $request->validate($rules);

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

        if (! $user->isStudent()) {
            if ($user->name !== $validated['name']) {
                $changed[] = 'name';
                $user->name = $validated['name'];
            }

            $phone = $validated['phone_number'] ?? null;

            if ($user->phone_number !== $phone) {
                $changed[] = 'phone_number';
                $user->forceFill(['phone_number' => $phone]);
            }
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
            $user->sendEmailVerificationNotification();
        }

        return $sensitiveEmailChange
            ? redirect()
                ->route('verification.notice')
                ->with('status', 'Email diperbarui. Verifikasi email baru sebelum memakai aplikasi kembali.')
            : redirect()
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
