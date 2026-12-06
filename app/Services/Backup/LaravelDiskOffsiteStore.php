<?php

namespace App\Services\Backup;

use App\Contracts\BackupOffsiteStore;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Driver off-site melalui Laravel Filesystem Disk (mis. object storage S3/MinIO sekolah).
 */
class LaravelDiskOffsiteStore implements BackupOffsiteStore
{
    public function __construct(
        private readonly string $diskName,
        private readonly string $prefix = 'sapa-jiwa-backups',
    ) {}

    public function driverName(): string
    {
        return 'disk:'.$this->diskName;
    }

    public function isConfigured(): bool
    {
        return trim($this->diskName) !== '' && config('filesystems.disks.'.$this->diskName) !== null;
    }

    public function targetDescription(): string
    {
        return 'Object Storage / Disk ('.$this->diskName.')';
    }

    public function sync(string $localFilePath, string $remoteName, string $sha256): array
    {
        if (! $this->isConfigured()) {
            return [
                'status' => 'not_configured',
                'target' => null,
                'message' => "Disk off-site '{$this->diskName}' belum dikonfigurasi.",
            ];
        }

        $safeName = basename($remoteName);
        $remotePath = trim($this->prefix, '/').'/'.$safeName;

        try {
            $stream = @fopen($localFilePath, 'rb');
            if ($stream === false) {
                return [
                    'status' => 'failed',
                    'target' => $this->diskName,
                    'message' => 'Gagal membuka berkas lokal untuk unggah off-site.',
                ];
            }

            try {
                $ok = Storage::disk($this->diskName)->put($remotePath, $stream);
            } finally {
                fclose($stream);
            }

            if (! $ok) {
                return [
                    'status' => 'failed',
                    'target' => $this->diskName,
                    'message' => 'Disk off-site menolak penulisan berkas backup.',
                ];
            }

            Storage::disk($this->diskName)->put($remotePath.'.sha256', $sha256.'  '.$safeName.PHP_EOL);

            return [
                'status' => 'synced',
                'target' => $this->diskName.':'.$remotePath,
                'message' => 'Berkas backup berhasil disalin ke disk off-site.',
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'failed',
                'target' => $this->diskName,
                'message' => 'Gagal mengunggah ke disk off-site: '.$exception->getMessage(),
            ];
        }
    }
}
