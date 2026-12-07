<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unggah, tampilkan, dan hapus foto profil milik pengguna sendiri.
 *
 * Tidak menerima parameter pengguna pada route sehingga setiap pengguna hanya
 * dapat mengakses dan mengubah foto profil akunnya sendiri.
 */
class ProfilePhotoController extends Controller
{
    public function show(Request $request, ProfilePhotoService $photos): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->hasCustomAvatar(), 404);

        $key = (string) $user->avatar_storage_key;
        abort_unless(preg_match('#^avatars/\d+/[A-Za-z0-9_-]+\.(jpg|png|webp)$#', $key) === 1, 404);

        $disk = Storage::disk($photos->diskName());
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, null, [
            'Content-Type' => $user->avatar_mime_type ?: 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function update(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'avatar.required' => 'Pilih berkas foto profil terlebih dahulu.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'avatar.mimes' => 'Format foto profil harus JPG, PNG, atau WebP.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $photos->update($user, $request->file('avatar'));

        AuditLogger::log('profile.photo_updated', $user, 'users', (string) $user->user_id);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function destroy(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasCustomAvatar()) {
            return redirect()
                ->route('profile.show')
                ->with('status', 'Foto profil sudah menggunakan avatar bawaan.');
        }

        $photos->delete($user);

        AuditLogger::log('profile.photo_deleted', $user, 'users', (string) $user->user_id);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Foto profil dihapus dan dikembalikan ke avatar bawaan.');
    }
}
