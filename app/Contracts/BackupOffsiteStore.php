<?php

namespace App\Contracts;

/**
 * Kontrak penyimpanan backup off-site yang dapat disesuaikan dengan
 * infrastruktur sekolah (belum dikonfigurasi, mount NAS/NFS, atau S3-compatible).
 */
interface BackupOffsiteStore
{
    public function driverName(): string;

    public function isConfigured(): bool;

    public function targetDescription(): string;

    /**
     * Menyalin berkas backup (dan checksum SHA-256) ke tujuan off-site.
     * Tidak pernah menyalin kunci enkripsi ke tujuan yang sama.
     *
     * @return array{status: 'not_configured'|'synced'|'failed', target: ?string, message: string}
     */
    public function sync(string $localFilePath, string $remoteName, string $sha256): array;
}
