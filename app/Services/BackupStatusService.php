<?php

namespace App\Services;

use App\Models\BackupRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use SplFileInfo;
use Throwable;

/**
 * Pembaca status dan riwayat backup aktual dari direktori backup (baik terpisah
 * maupun lokal), tabel `backup_runs`, dan `storage/logs/backup.log`.
 */
class BackupStatusService
{
    public function __construct(
        private readonly BackupManagerService $manager,
        private readonly BackupCryptoService $crypto,
        private readonly SystemSettingsService $settings,
    ) {}

    /**
     * Ringkasan status backup untuk Dashboard Overview dan halaman Backup.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $directory = $this->manager->backupDirectory();
        $monthlyDirectory = $directory.DIRECTORY_SEPARATOR.'monthly';
        $isSeparated = $this->manager->isSeparatedFromApp();

        $dailyFiles = $this->readDirectory($directory, 'daily');
        $monthlyFiles = $this->readDirectory($monthlyDirectory, 'monthly');

        $allFiles = $dailyFiles
            ->concat($monthlyFiles)
            ->sortByDesc('modified_timestamp')
            ->values();

        $latestDatabase = $allFiles->first(fn (array $file): bool => $file['type'] === 'database');
        $latestAttachments = $allFiles->first(fn (array $file): bool => $file['type'] === 'attachments');

        $missedThreshold = $this->settings->getInt('backup_missed_threshold_hours', 26);
        $rpoStatus = 'missing';
        $rpoLabel = 'Belum ada berkas backup database';
        $hoursSince = null;

        if ($latestDatabase !== null) {
            /** @var Carbon $modifiedAt */
            $modifiedAt = $latestDatabase['modified_at'];
            $hoursSince = (int) floor($modifiedAt->diffInHours(now()));

            if ($hoursSince <= 24) {
                $rpoStatus = 'healthy';
                $rpoLabel = 'Dalam batas RPO 24 jam';
            } else {
                $rpoStatus = 'stale';
                $rpoLabel = 'Melebihi target RPO 24 jam';
            }
        }

        $offsite = $this->manager->offsiteStore();
        $disk = $this->readDiskMetrics($directory);

        $directoryLabel = $isSeparated
            ? $directory
            : 'storage/app/'.trim((string) config('sapa.backup.directory', 'backups'), '/\\');

        return [
            'directory_label' => $directoryLabel,
            'directory_exists' => File::isDirectory($directory),
            'is_separated' => $isSeparated,
            'encryption_configured' => $this->crypto->isConfigured(),
            'require_encryption' => (bool) config('sapa.backup.require_encryption', false),
            'allow_web_restore' => (bool) config('sapa.backup.allow_web_restore', false),
            'offsite_driver' => $offsite->driverName(),
            'offsite_configured' => $offsite->isConfigured(),
            'offsite_description' => $offsite->targetDescription(),
            'is_locked' => $this->manager->isLocked(),
            'schedule_time' => $this->settings->getString('backup_schedule_time', '01:00'),
            'missed_threshold_hours' => $missedThreshold,
            'daily_retention_days' => $this->settings->getInt(
                'backup_daily_retention_days',
                (int) config('sapa.backup.daily_retention_days', 30),
            ),
            'monthly_retention_months' => $this->settings->getInt(
                'backup_monthly_retention_months',
                (int) config('sapa.backup.monthly_retention_months', 3),
            ),
            'storage_warning_percent' => $this->settings->getInt('backup_storage_warning_percent', 85),
            'disk' => $disk,
            'latest_database' => $latestDatabase,
            'latest_attachments' => $latestAttachments,
            'daily_count' => $dailyFiles->count(),
            'monthly_count' => $monthlyFiles->count(),
            'total_size_bytes' => (int) $allFiles->sum('size_bytes'),
            'rpo_status' => $rpoStatus,
            'rpo_label' => $rpoLabel,
            'rpo_hours_since' => $hoursSince,
            'files' => $allFiles,
            'logs' => $this->readBackupLog(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function readDirectory(string $directory, string $tier): Collection
    {
        if (! File::isDirectory($directory)) {
            return collect();
        }

        $verifiedFilenames = [];
        try {
            $verifiedFilenames = BackupRun::query()
                ->where('checksum_verified', true)
                ->whereNotNull('db_filename')
                ->pluck('db_filename')
                ->all();
        } catch (Throwable) {
            $verifiedFilenames = [];
        }

        return collect(File::files($directory))
            ->filter(fn (SplFileInfo $file): bool => preg_match('/\.(?:dump|dump\.enc|zip|zip\.enc)$/i', $file->getFilename()) === 1)
            ->map(function (SplFileInfo $file) use ($tier, $verifiedFilenames): array {
                $name = $file->getFilename();
                $lower = strtolower($name);
                $isEncrypted = str_ends_with($lower, '.enc');
                $isDatabase = str_ends_with($lower, '.dump') || str_ends_with($lower, '.dump.enc');
                $mtime = $file->getMTime();
                $size = $file->getSize();
                $hasChecksum = File::isFile($file->getPathname().'.sha256');

                return [
                    'filename' => $name,
                    'type' => $isDatabase ? 'database' : 'attachments',
                    'type_label' => $isDatabase
                        ? ($isEncrypted ? 'Database Terenkripsi (.dump.enc)' : 'Database (.dump)')
                        : ($isEncrypted ? 'Lampiran Terenkripsi (.zip.enc)' : 'Arsip Lampiran (.zip)'),
                    'tier' => $tier,
                    'tier_label' => $tier === 'monthly' ? 'Arsip Bulanan' : 'Backup Harian',
                    'is_encrypted' => $isEncrypted,
                    'has_checksum' => $hasChecksum,
                    'checksum_verified' => in_array($name, $verifiedFilenames, true),
                    'size_bytes' => $size,
                    'size_human' => $this->formatBytes($size),
                    'modified_timestamp' => $mtime,
                    'modified_at' => Carbon::createFromTimestamp($mtime),
                ];
            })
            ->sortByDesc('modified_timestamp')
            ->values();
    }

    /**
     * @return array{used_percent: ?float, free_bytes: ?int, free_human: string, total_bytes: ?int, total_human: string}
     */
    private function readDiskMetrics(string $directory): array
    {
        $probeDir = is_dir($directory) ? $directory : dirname($directory);
        if (! is_dir($probeDir)) {
            $probeDir = storage_path();
        }

        $total = @disk_total_space($probeDir);
        $free = @disk_free_space($probeDir);

        if (! is_float($total) || ! is_float($free) || $total <= 0) {
            return [
                'used_percent' => null,
                'free_bytes' => null,
                'free_human' => 'Tidak terdeteksi',
                'total_bytes' => null,
                'total_human' => 'Tidak terdeteksi',
            ];
        }

        return [
            'used_percent' => round((($total - $free) / $total) * 100, 1),
            'free_bytes' => (int) $free,
            'free_human' => $this->formatBytes((int) $free),
            'total_bytes' => (int) $total,
            'total_human' => $this->formatBytes((int) $total),
        ];
    }

    /**
     * Membaca 30 baris terakhir dari `storage/logs/backup.log` tanpa membocorkan path penuh OS.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function readBackupLog(int $limit = 30): Collection
    {
        $logPath = storage_path('logs/backup.log');

        if (! File::isFile($logPath) || ! is_readable($logPath)) {
            return collect();
        }

        $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (! is_array($lines) || $lines === []) {
            return collect();
        }

        return collect(array_slice(array_reverse($lines), 0, $limit))
            ->map(function (string $line): array {
                $timestamp = null;
                $message = $line;
                $files = [];
                $status = 'info';

                if (preg_match('/^(\S+)\s+(.*)$/', $line, $matches) === 1) {
                    try {
                        $timestamp = Carbon::parse($matches[1]);
                    } catch (\Throwable) {
                        $timestamp = null;
                    }

                    $rest = $matches[2];
                    $jsonPos = strpos($rest, '{');

                    if ($jsonPos !== false) {
                        $message = trim(substr($rest, 0, $jsonPos));
                        $decoded = json_decode(substr($rest, $jsonPos), true);

                        if (is_array($decoded)) {
                            foreach ($decoded as $key => $val) {
                                if (is_string($val)) {
                                    $files[(string) $key] = basename(str_replace('\\', '/', $val));
                                }
                            }
                        }
                    } else {
                        $message = trim($rest);
                    }
                }

                $lower = strtolower($message);
                if (str_contains($lower, 'selesai') || str_contains($lower, 'success')) {
                    $status = 'success';
                } elseif (str_contains($lower, 'gagal') || str_contains($lower, 'fail') || str_contains($lower, 'error')) {
                    $status = 'failed';
                }

                return [
                    'timestamp' => $timestamp,
                    'message' => $message !== '' ? $message : 'Aktivitas backup',
                    'files' => $files,
                    'status' => $status,
                ];
            })
            ->values();
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / 1024 / 1024, 2).' MB';
        }

        return number_format($bytes / 1024 / 1024 / 1024, 2).' GB';
    }
}
