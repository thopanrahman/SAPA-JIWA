<?php

namespace App\Services\Backup;

use App\Contracts\BackupOffsiteStore;

/**
 * Driver default ketika penyimpanan off-site sekolah belum dikonfigurasi.
 * Melaporkan status jujur `not_configured` tanpa berpura-pura berhasil.
 */
class NullOffsiteStore implements BackupOffsiteStore
{
    public function driverName(): string
    {
        return 'none';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function targetDescription(): string
    {
        return 'Belum dikonfigurasi (menunggu lokasi NAS/server cadangan/S3 dari IT sekolah)';
    }

    public function sync(string $localFilePath, string $remoteName, string $sha256): array
    {
        return [
            'status' => 'not_configured',
            'target' => null,
            'message' => 'Penyimpanan off-site belum dikonfigurasi.',
        ];
    }
}
