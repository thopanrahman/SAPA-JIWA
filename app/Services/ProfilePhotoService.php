<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Manajemen foto profil permanen (upload, re-encode aman via GD, simpan ke
 * disk privat/S3, dan hapus kembali ke avatar default).
 *
 * Setiap gambar divalidasi ekstensi + MIME `finfo` + magic-byte, lalu
 * didekode & dire-encode ulang dengan PHP GD (maks 512x512 px) untuk membuang
 * metadata EXIF dan menetralkan payload berbahaya/polyglot.
 */
class ProfilePhotoService
{
    public const MAX_BYTES = 2 * 1024 * 1024; // 2 MB

    public const MAX_DIMENSION = 512;

    /** @var array<string, list<string>> */
    private const ALLOWED = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    public function diskName(): string
    {
        return (string) config('sapa.storage.avatars_disk', 'local');
    }

    /**
     * @throws ValidationException
     */
    public function update(User $user, UploadedFile $file): void
    {
        $size = (int) ($file->getSize() ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'avatar' => 'Ukuran foto profil maksimal 2 MB.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! isset(self::ALLOWED[$extension])) {
            throw ValidationException::withMessages([
                'avatar' => 'Format foto profil harus JPG, PNG, atau WebP.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'avatar' => 'Berkas foto profil tidak dapat dibaca.',
            ]);
        }

        $rawBytes = @file_get_contents($realPath);
        if (! is_string($rawBytes) || $rawBytes === '') {
            throw ValidationException::withMessages([
                'avatar' => 'Berkas foto profil tidak dapat dibaca.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string) ($finfo->buffer($rawBytes) ?: '')));
        if (! in_array($detectedMime, self::ALLOWED[$extension], true)) {
            throw ValidationException::withMessages([
                'avatar' => 'Isi berkas tidak sesuai dengan format gambar yang diizinkan.',
            ]);
        }

        $encoded = $this->sanitizeAndReencode($realPath, $detectedMime);
        $targetExt = $encoded['ext'];
        $targetMime = $encoded['mime'];
        $targetKey = 'avatars/'.$user->user_id.'/'.Str::random(40).'.'.$targetExt;

        $disk = Storage::disk($this->diskName());

        try {
            $written = $disk->put($targetKey, $encoded['bytes'], ['visibility' => 'private']);
        } catch (Throwable $exception) {
            throw new RuntimeException('Gagal menyimpan foto profil ke penyimpanan.', previous: $exception);
        }

        if (! $written) {
            throw new RuntimeException('Gagal menyimpan foto profil ke penyimpanan.');
        }

        $oldKey = $user->avatar_storage_key;

        $user->forceFill([
            'avatar_storage_key' => $targetKey,
            'avatar_mime_type' => $targetMime,
        ])->save();

        if (is_string($oldKey) && $oldKey !== '' && $oldKey !== $targetKey) {
            try {
                $disk->delete($oldKey);
            } catch (Throwable) {
                // Abaikan error pembersihan berkas lama agar pembaruan tetap berhasil.
            }
        }
    }

    public function delete(User $user): void
    {
        $oldKey = $user->avatar_storage_key;

        $user->forceFill([
            'avatar_storage_key' => null,
            'avatar_mime_type' => null,
        ])->save();

        if (is_string($oldKey) && $oldKey !== '') {
            try {
                Storage::disk($this->diskName())->delete($oldKey);
            } catch (Throwable) {
                // Abaikan kegagalan penghapusan objek lama di storage.
            }
        }
    }

    /**
     * @return array{bytes: string, mime: string, ext: string}
     *
     * @throws ValidationException
     */
    private function sanitizeAndReencode(string $path, string $detectedMime): array
    {
        $source = match ($detectedMime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if ($source === false) {
            throw ValidationException::withMessages([
                'avatar' => 'Foto profil tidak valid atau rusak. Gunakan berkas JPG, PNG, atau WebP yang valid.',
            ]);
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000) {
            imagedestroy($source);

            throw ValidationException::withMessages([
                'avatar' => 'Dimensi foto profil tidak didukung.',
            ]);
        }

        // Center-crop persegi lalu resize ke maksimal 512x512 px.
        $side = min($width, $height);
        $srcX = (int) floor(($width - $side) / 2);
        $srcY = (int) floor(($height - $side) / 2);
        $targetSize = min($side, self::MAX_DIMENSION);

        $canvas = imagecreatetruecolor($targetSize, $targetSize);
        if ($canvas === false) {
            imagedestroy($source);
            throw new RuntimeException('Gagal memproses gambar profil.');
        }

        $preserveAlpha = $detectedMime === 'image/png' || $detectedMime === 'image/webp';
        if ($preserveAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetSize, $targetSize, $transparent);
        }

        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $side, $side);
        imagedestroy($source);

        ob_start();
        if ($detectedMime === 'image/png') {
            imagepng($canvas, null, 6);
            $mime = 'image/png';
            $ext = 'png';
        } elseif ($detectedMime === 'image/webp' && function_exists('imagewebp')) {
            imagewebp($canvas, null, 85);
            $mime = 'image/webp';
            $ext = 'webp';
        } else {
            imagejpeg($canvas, null, 85);
            $mime = 'image/jpeg';
            $ext = 'jpg';
        }
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);

        if ($bytes === '') {
            throw new RuntimeException('Gagal mengodekan ulang foto profil.');
        }

        return [
            'bytes' => $bytes,
            'mime' => $mime,
            'ext' => $ext,
        ];
    }
}
