<?php

namespace App\Services\Backup;

use App\Contracts\BackupOffsiteStore;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Driver off-site untuk jalur mount lokal/jaringan (mis. NAS sekolah, NFS,
 * SMB mount, atau disk terpisah di luar server aplikasi).
 */
class LocalMountOffsiteStore implements BackupOffsiteStore
{
    public function __construct(
        private readonly string $targetPath,
    ) {}

    public function driverName(): string
    {
        return 'local_mount';
    }

    public function isConfigured(): bool
    {
        return trim($this->targetPath) !== '';
    }

    public function targetDescription(): string
    {
        return 'Mount / Direktori Terpisah ('.$this->targetPath.')';
    }

    public function sync(string $localFilePath, string $remoteName, string $sha256): array
    {
        if (! $this->isConfigured()) {
            return [
                'status' => 'not_configured',
                'target' => null,
                'message' => 'SAPA_BACKUP_OFFSITE_PATH belum diatur.',
            ];
        }

        try {
            File::ensureDirectoryExists($this->targetPath);
            $safeName = basename($remoteName);
            $destination = rtrim($this->targetPath, '/\\').DIRECTORY_SEPARATOR.$safeName;

            if (! @copy($localFilePath, $destination)) {
                return [
                    'status' => 'failed',
                    'target' => $this->targetPath,
                    'message' => 'Gagal menyalin berkas backup ke direktori off-site.',
                ];
            }

            $copiedHash = hash_file('sha256', $destination);
            if ($copiedHash === false || ! hash_equals(strtolower($sha256), strtolower($copiedHash))) {
                @unlink($destination);

                return [
                    'status' => 'failed',
                    'target' => $this->targetPath,
                    'message' => 'Verifikasi SHA-256 salinan off-site gagal; berkas tujuan dibatalkan.',
                ];
            }

            File::put($destination.'.sha256', $sha256.'  '.$safeName.PHP_EOL);

            return [
                'status' => 'synced',
                'target' => $this->targetPath,
                'message' => 'Berkas dan manifest SHA-256 tersalin dan terverifikasi di lokasi off-site.',
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'failed',
                'target' => $this->targetPath,
                'message' => 'Gagal sinkronisasi off-site: '.$exception->getMessage(),
            ];
        }
    }
}
