<?php

namespace App\Services;

use App\Contracts\BackupOffsiteStore;
use App\Models\BackupRun;
use App\Models\User;
use App\Services\Backup\LaravelDiskOffsiteStore;
use App\Services\Backup\LocalMountOffsiteStore;
use App\Services\Backup\NullOffsiteStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Orkestrator backup terenkripsi, verifikasi integritas, pemulihan terkontrol,
 * kunci konkurensi, dan pemeriksaan kesehatan operasional backup SAPA JIWA.
 */
class BackupManagerService
{
    public const LOCK_KEY = 'sapa:backup-restore-lock';

    private const LOCK_SECONDS = 1800;

    public function __construct(
        private readonly BackupCryptoService $crypto,
        private readonly SystemAlertService $alerts,
        private readonly SystemSettingsService $settings,
    ) {}

    public function backupDirectory(): string
    {
        $external = trim((string) config('sapa.backup.path', ''));

        if ($external !== '') {
            return rtrim($external, '/\\');
        }

        return storage_path('app/'.trim((string) config('sapa.backup.directory', 'backups'), '/\\'));
    }

    public function isSeparatedFromApp(): bool
    {
        $dir = str_replace('\\', '/', $this->backupDirectory());
        $appBase = rtrim(str_replace('\\', '/', base_path()), '/');

        return ! str_starts_with(strtolower($dir), strtolower($appBase.'/'));
    }

    public function offsiteStore(): BackupOffsiteStore
    {
        $driver = strtolower(trim((string) config('sapa.backup.offsite_driver', 'none')));

        return match ($driver) {
            'local_mount' => new LocalMountOffsiteStore((string) config('sapa.backup.offsite_path', '')),
            's3', 'disk' => new LaravelDiskOffsiteStore(
                (string) config('sapa.backup.offsite_disk', 's3'),
                (string) config('sapa.backup.offsite_prefix', 'sapa-jiwa-backups'),
            ),
            default => new NullOffsiteStore,
        };
    }

    public function isLocked(): bool
    {
        $lock = Cache::lock(self::LOCK_KEY, 5);

        if ($lock->get()) {
            $lock->release();

            return false;
        }

        return true;
    }

    /**
     * Memvalidasi nama berkas backup agar bebas path traversal & shell injection.
     */
    public function resolveSafeBackupPath(string $filename, bool $allowAttachments = true): string
    {
        $clean = basename(trim($filename));
        $pattern = $allowAttachments
            ? '/^[A-Za-z0-9._-]+\.(?:dump|dump\.enc|zip|zip\.enc)$/'
            : '/^[A-Za-z0-9._-]+\.(?:dump|dump\.enc)$/';

        if ($clean === '' || $clean !== trim($filename) || preg_match($pattern, $clean) !== 1) {
            throw new RuntimeException('Nama berkas backup tidak valid.');
        }

        $directory = $this->backupDirectory();
        $candidate = $directory.DIRECTORY_SEPARATOR.$clean;

        if (! File::isFile($candidate)) {
            $monthlyCandidate = $directory.DIRECTORY_SEPARATOR.'monthly'.DIRECTORY_SEPARATOR.$clean;
            if (File::isFile($monthlyCandidate)) {
                $candidate = $monthlyCandidate;
            }
        }

        $realDir = realpath($directory);
        $realFile = realpath($candidate);

        if ($realDir === false || $realFile === false) {
            throw new RuntimeException('Berkas backup tidak ditemukan: '.$clean);
        }

        $normDir = rtrim(str_replace('\\', '/', $realDir), '/').'/';
        $normFile = str_replace('\\', '/', $realFile);

        if (! str_starts_with(strtolower($normFile), strtolower($normDir))) {
            throw new RuntimeException('Akses berkas di luar direktori backup ditolak.');
        }

        return $realFile;
    }

    /**
     * Menjalankan backup database PostgreSQL + arsip lampiran privat dengan
     * enkripsi AES-256-GCM (bila kunci tersedia), checksum SHA-256, verifikasi
     * integritas, sinkronisasi off-site, retensi terkontrol, dan Audit Log.
     */
    public function runBackup(?User $actor = null, string $triggerSource = 'cli'): BackupRun
    {
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new RuntimeException('Proses backup atau restore lain sedang berjalan. Tunggu hingga selesai.');
        }

        $timestamp = now()->format('Ymd-His');
        $directory = $this->backupDirectory();
        $run = BackupRun::create([
            'operation' => BackupRun::OP_BACKUP,
            'status' => BackupRun::STATUS_RUNNING,
            'trigger_source' => $triggerSource,
            'actor_user_id' => $actor?->user_id,
            'offsite_status' => 'not_configured',
            'started_at' => now(),
        ]);

        AuditLogger::log('backup.started', $actor, 'backup_runs', (string) $run->backup_run_id, [
            'trigger_source' => $triggerSource,
        ]);

        $rawDumpPath = $directory.DIRECTORY_SEPARATOR.'sapa_jiwa-'.$timestamp.'.dump';
        $rawZipPath = $directory.DIRECTORY_SEPARATOR.'attachments-'.$timestamp.'.zip';
        $finalDumpPath = $rawDumpPath;
        $finalZipPath = $rawZipPath;

        try {
            File::ensureDirectoryExists($directory);

            $requireEncryption = (bool) config('sapa.backup.require_encryption', false);
            $shouldEncrypt = $this->crypto->isConfigured();

            if ($requireEncryption && ! $shouldEncrypt) {
                throw new RuntimeException('Enkripsi backup diwajibkan (SAPA_BACKUP_REQUIRE_ENCRYPTION=true), tetapi SAPA_BACKUP_ENCRYPTION_KEY belum diatur.');
            }

            // 1. Dump PostgreSQL (array args — tanpa shell interpolation).
            $this->executePgDump($rawDumpPath);

            // 2. Arsipkan lampiran privat.
            $this->archiveAttachments($rawZipPath);

            // 3. Enkripsi AES-256-GCM bila kunci dikonfigurasi & hitung SHA-256.
            $isEncrypted = false;
            $algorithm = null;

            if ($shouldEncrypt) {
                $finalDumpPath = $rawDumpPath.'.enc';
                $finalZipPath = $rawZipPath.'.enc';

                $dumpEnc = $this->crypto->encryptFile($rawDumpPath, $finalDumpPath);
                $zipEnc = $this->crypto->encryptFile($rawZipPath, $finalZipPath);

                @unlink($rawDumpPath);
                @unlink($rawZipPath);

                $dbSha = $dumpEnc['sha256'];
                $dbSize = $dumpEnc['size_bytes'];
                $attSha = $zipEnc['sha256'];
                $attSize = $zipEnc['size_bytes'];
                $isEncrypted = true;
                $algorithm = BackupCryptoService::ALGORITHM;
            } else {
                $dbSha = $this->crypto->checksum($finalDumpPath);
                $dbSize = (int) filesize($finalDumpPath);
                $attSha = $this->crypto->checksum($finalZipPath);
                $attSize = (int) filesize($finalZipPath);
            }

            // Tulis manifest checksum sidecar.
            File::put($finalDumpPath.'.sha256', $dbSha.'  '.basename($finalDumpPath).PHP_EOL);
            File::put($finalZipPath.'.sha256', $attSha.'  '.basename($finalZipPath).PHP_EOL);

            // 4. Verifikasi integritas langsung (checksum + dekripsi bila terenkripsi).
            $verify = $isEncrypted
                ? $this->crypto->verifyEncryptedFile($finalDumpPath, $dbSha)
                : [
                    'valid' => hash_equals($dbSha, $this->crypto->checksum($finalDumpPath)),
                    'sha256' => $dbSha,
                    'algorithm' => 'sha256',
                    'message' => 'Checksum SHA-256 valid.',
                ];

            if (! $verify['valid']) {
                $this->alerts->recordBackupIntegrityFailure(basename($finalDumpPath), $verify['message'], $actor);
                throw new RuntimeException('Verifikasi integritas pasca-backup gagal: '.$verify['message']);
            }

            // 5. Sinkronisasi off-site (jujur melaporkan not_configured bila belum diatur).
            $offsite = $this->offsiteStore();
            $dbSync = $offsite->sync($finalDumpPath, basename($finalDumpPath), $dbSha);
            if ($dbSync['status'] === 'synced') {
                $attSync = $offsite->sync($finalZipPath, basename($finalZipPath), $attSha);
                if ($attSync['status'] === 'failed') {
                    $dbSync = $attSync;
                }
            }

            if ($dbSync['status'] === 'failed') {
                $this->alerts->recordBackupFailure('offsite', $dbSync['message'], 'backup.log#'.$timestamp);
            }

            // 6. Retensi harian & arsip bulanan terkontrol sesuai kebijakan.
            $this->pruneDaily($directory);
            $this->monthlyArchive($directory, $finalDumpPath, $finalZipPath);

            $run->forceFill([
                'status' => BackupRun::STATUS_COMPLETED,
                'db_filename' => basename($finalDumpPath),
                'db_size_bytes' => $dbSize,
                'db_sha256' => $dbSha,
                'attachments_filename' => basename($finalZipPath),
                'attachments_size_bytes' => $attSize,
                'attachments_sha256' => $attSha,
                'is_encrypted' => $isEncrypted,
                'encryption_algorithm' => $algorithm,
                'checksum_verified' => true,
                'offsite_status' => $dbSync['status'],
                'offsite_target' => $dbSync['target'],
                'finished_at' => now(),
            ])->save();

            $this->logSummary('backup selesai', [
                'database' => basename($finalDumpPath),
                'attachments' => basename($finalZipPath),
                'encrypted' => $isEncrypted ? 'yes' : 'no',
                'offsite' => $dbSync['status'],
            ]);

            AuditLogger::log('backup.completed', $actor, 'backup_runs', (string) $run->backup_run_id, [
                'trigger_source' => $triggerSource,
                'db_filename' => $run->db_filename,
                'db_size_bytes' => $dbSize,
                'is_encrypted' => $isEncrypted,
                'checksum_verified' => true,
                'offsite_status' => $dbSync['status'],
            ]);

            // Periksa kapasitas disk penyimpanan backup setelah selesai.
            $this->checkDiskCapacity();

            return $run->fresh();
        } catch (Throwable $exception) {
            @unlink($rawDumpPath);
            @unlink($rawZipPath);

            $safeError = AlertSanitizer::sanitizeText($exception->getMessage(), 500);

            $run->forceFill([
                'status' => BackupRun::STATUS_FAILED,
                'error_summary' => $safeError,
                'finished_at' => now(),
            ])->save();

            $stage = str_contains(strtolower($exception->getMessage()), 'lampiran') ? 'attachments' : 'database';

            $this->logSummary('backup gagal', [
                'stage' => $stage,
                'error' => $safeError !== '' ? $safeError : 'Backup gagal dijalankan',
            ]);

            $this->alerts->recordBackupFailure($stage, $exception->getMessage(), 'backup.log#'.$timestamp);

            AuditLogger::log('backup.failed', $actor, 'backup_runs', (string) $run->backup_run_id, [
                'trigger_source' => $triggerSource,
                'stage' => $stage,
                'error' => $safeError,
            ], 'failed');

            return $run->fresh();
        } finally {
            $lock->release();
        }
    }

    /**
     * Memverifikasi integritas checksum SHA-256 dan kemampuan dekripsi berkas backup
     * tanpa mengubah database aktif.
     *
     * @return array{valid: bool, filename: string, is_encrypted: bool, sha256: string, expected_sha256: ?string, message: string}
     */
    public function verifyBackupFile(string $filename, ?User $actor = null): array
    {
        $path = $this->resolveSafeBackupPath($filename, allowAttachments: true);
        $safeName = basename($path);
        $isEncrypted = str_ends_with(strtolower($safeName), '.enc');

        $expectedSha = $this->findExpectedSha256($path, $safeName);
        $actualSha = $this->crypto->checksum($path);

        if ($isEncrypted) {
            $result = $this->crypto->verifyEncryptedFile($path, $expectedSha);
            $valid = $result['valid'];
            $message = $result['message'];
        } else {
            if ($expectedSha !== null && ! hash_equals(strtolower($expectedSha), strtolower($actualSha))) {
                $valid = false;
                $message = 'Checksum SHA-256 tidak cocok dengan manifest integritas (berkas mungkin rusak atau berubah).';
            } else {
                $valid = true;
                $message = $expectedSha !== null
                    ? 'Checksum SHA-256 cocok (arsip tidak terenkripsi).'
                    : 'Checksum SHA-256 terhitung (belum ada manifest pembanding; arsip tidak terenkripsi).';
            }
        }

        if (! $valid) {
            $this->alerts->recordBackupIntegrityFailure($safeName, $message, $actor);
        } else {
            BackupRun::query()
                ->where('db_filename', $safeName)
                ->update(['checksum_verified' => true]);
        }

        AuditLogger::log('backup.verified', $actor, 'backup_runs', $safeName, [
            'filename' => $safeName,
            'is_encrypted' => $isEncrypted,
            'valid' => $valid,
            'has_expected_sha256' => $expectedSha !== null,
        ], $valid ? 'success' : 'failed');

        return [
            'valid' => $valid,
            'filename' => $safeName,
            'is_encrypted' => $isEncrypted,
            'sha256' => $actualSha,
            'expected_sha256' => $expectedSha,
            'message' => $message,
        ];
    }

    /**
     * Memulihkan database dari berkas backup terverifikasi dengan kunci konkurensi,
     * pre-restore safety snapshot, dekripsi aman sementara, dan pencatatan Audit Log.
     */
    public function restoreFromBackup(
        string $filename,
        ?User $actor = null,
        string $triggerSource = 'cli',
        bool $createPreRestoreBackup = true,
    ): BackupRun {
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new RuntimeException('Proses backup atau restore lain sedang berjalan. Tunggu hingga selesai.');
        }

        $run = BackupRun::create([
            'operation' => BackupRun::OP_RESTORE,
            'status' => BackupRun::STATUS_RUNNING,
            'trigger_source' => $triggerSource,
            'actor_user_id' => $actor?->user_id,
            'db_filename' => basename($filename),
            'offsite_status' => 'not_configured',
            'started_at' => now(),
        ]);

        AuditLogger::log('restore.started', $actor, 'backup_runs', (string) $run->backup_run_id, [
            'trigger_source' => $triggerSource,
            'source_file' => basename($filename),
        ]);

        $tempDecrypted = null;

        try {
            $sourcePath = $this->resolveSafeBackupPath($filename, allowAttachments: false);
            $safeName = basename($sourcePath);
            $isEncrypted = str_ends_with(strtolower($safeName), '.enc');

            // 1. Verifikasi integritas & dekripsi sebelum menyentuh database.
            $expectedSha = $this->findExpectedSha256($sourcePath, $safeName);
            if ($isEncrypted) {
                $check = $this->crypto->verifyEncryptedFile($sourcePath, $expectedSha);
                if (! $check['valid']) {
                    throw new RuntimeException($check['message']);
                }
                $sourceSha = $check['sha256'];
            } else {
                $sourceSha = $this->crypto->checksum($sourcePath);
                if ($expectedSha !== null && ! hash_equals(strtolower($expectedSha), strtolower($sourceSha))) {
                    throw new RuntimeException('Checksum SHA-256 berkas backup tidak cocok; restore dibatalkan.');
                }
            }

            // 2. Buat snapshot pengaman sebelum menimpa database.
            $preRestoreFile = null;
            if ($createPreRestoreBackup) {
                $preRestoreFile = $this->createPreRestoreSnapshot();
            }

            // 3. Dekripsi ke berkas sementara bila terenkripsi.
            $restoreInputPath = $sourcePath;
            if ($isEncrypted) {
                $tempDecrypted = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sapa_restore_'.bin2hex(random_bytes(8)).'.dump';
                $this->crypto->decryptFile($sourcePath, $tempDecrypted);
                $restoreInputPath = $tempDecrypted;
            }

            // 4. Jalankan pg_restore dengan array argumen aman (tanpa shell).
            $this->executePgRestore($restoreInputPath);

            $run->forceFill([
                'status' => BackupRun::STATUS_COMPLETED,
                'db_filename' => $safeName,
                'db_size_bytes' => (int) filesize($sourcePath),
                'db_sha256' => $sourceSha,
                'is_encrypted' => $isEncrypted,
                'encryption_algorithm' => $isEncrypted ? BackupCryptoService::ALGORITHM : null,
                'checksum_verified' => true,
                'pre_restore_backup_file' => $preRestoreFile,
                'finished_at' => now(),
            ])->save();

            $this->logSummary('restore selesai', [
                'source' => $safeName,
                'pre_restore' => $preRestoreFile ?? 'none',
            ]);

            AuditLogger::log('restore.completed', $actor, 'backup_runs', (string) $run->backup_run_id, [
                'trigger_source' => $triggerSource,
                'source_file' => $safeName,
                'pre_restore_backup_file' => $preRestoreFile,
            ]);

            return $run->fresh();
        } catch (Throwable $exception) {
            $safeError = AlertSanitizer::sanitizeText($exception->getMessage(), 500);

            $run->forceFill([
                'status' => BackupRun::STATUS_FAILED,
                'error_summary' => $safeError,
                'finished_at' => now(),
            ])->save();

            $this->logSummary('restore gagal', [
                'source' => basename($filename),
                'error' => $safeError,
            ]);

            $this->alerts->recordRestoreFailure($filename, $exception->getMessage(), $actor);

            AuditLogger::log('restore.failed', $actor, 'backup_runs', (string) $run->backup_run_id, [
                'trigger_source' => $triggerSource,
                'source_file' => basename($filename),
                'error' => $safeError,
            ], 'failed');

            return $run->fresh();
        } finally {
            if ($tempDecrypted !== null && is_file($tempDecrypted)) {
                @unlink($tempDecrypted);
            }
            $lock->release();
        }
    }

    /**
     * Memeriksa jadwal backup terlewat dan ambang kapasitas disk penyimpanan.
     *
     * @return array{missed_backup: bool, disk_warning: bool, disk_used_percent: ?float, disk_free_bytes: ?int}
     */
    public function checkOperationalHealth(?BackupStatusService $statusService = null): array
    {
        $status = ($statusService ?? app(BackupStatusService::class))->summary();
        $thresholdHours = $this->settings->getInt('backup_missed_threshold_hours', 26);
        $notifyMissed = $this->settings->getBool('alerts_notify_missed_backup', true);

        $latestDb = $status['latest_database'];
        /** @var Carbon|null $lastBackupAt */
        $lastBackupAt = $latestDb['modified_at'] ?? null;

        $missedBackup = $lastBackupAt === null || $lastBackupAt->diffInHours(now()) >= $thresholdHours;

        if ($missedBackup && $notifyMissed) {
            $this->alerts->recordMissedBackupSchedule($lastBackupAt, $thresholdHours);
        }

        $disk = $this->checkDiskCapacity();

        return [
            'missed_backup' => $missedBackup,
            'disk_warning' => $disk['warning'],
            'disk_used_percent' => $disk['used_percent'],
            'disk_free_bytes' => $disk['free_bytes'],
        ];
    }

    /**
     * @return array{warning: bool, used_percent: ?float, free_bytes: ?int, total_bytes: ?int}
     */
    public function checkDiskCapacity(): array
    {
        $dir = $this->backupDirectory();
        $probeDir = is_dir($dir) ? $dir : dirname($dir);

        if (! is_dir($probeDir)) {
            $probeDir = storage_path();
        }

        $total = @disk_total_space($probeDir);
        $free = @disk_free_space($probeDir);

        if (! is_float($total) || ! is_float($free) || $total <= 0) {
            return ['warning' => false, 'used_percent' => null, 'free_bytes' => null, 'total_bytes' => null];
        }

        $usedPercent = round((($total - $free) / $total) * 100, 1);
        $threshold = $this->settings->getInt('backup_storage_warning_percent', 85);
        $warning = $usedPercent >= $threshold;

        if ($warning && $this->settings->getBool('alerts_notify_storage_warning', true)) {
            $this->alerts->recordStorageCapacityWarning($usedPercent, (int) $free, $threshold);
        }

        return [
            'warning' => $warning,
            'used_percent' => $usedPercent,
            'free_bytes' => (int) $free,
            'total_bytes' => (int) $total,
        ];
    }

    private function executePgDump(string $dumpPath): void
    {
        $connection = config('database.connections.pgsql');

        $command = [
            (string) config('sapa.backup.pg_dump', 'pg_dump'),
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--dbname='.$connection['database'],
            '--host='.$connection['host'],
            '--port='.(string) $connection['port'],
            '--username='.$connection['username'],
            '--file='.$dumpPath,
        ];

        $result = Process::env(['PGPASSWORD' => (string) $connection['password']])
            ->timeout(600)
            ->run($command);

        if (! $result->successful()) {
            $err = trim($result->errorOutput());
            throw new RuntimeException($err !== '' ? $err : 'pg_dump gagal dijalankan.');
        }
    }

    private function executePgRestore(string $dumpPath): void
    {
        $connection = config('database.connections.pgsql');

        $result = Process::env(['PGPASSWORD' => (string) $connection['password']])
            ->timeout(1800)
            ->run([
                (string) config('sapa.backup.pg_restore', 'pg_restore'),
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-privileges',
                '--dbname='.$connection['database'],
                '--host='.$connection['host'],
                '--port='.(string) $connection['port'],
                '--username='.$connection['username'],
                $dumpPath,
            ]);

        if (! $result->successful()) {
            $err = trim($result->errorOutput());
            throw new RuntimeException($err !== '' ? $err : 'pg_restore mengembalikan status gagal.');
        }
    }

    private function createPreRestoreSnapshot(): string
    {
        $directory = $this->backupDirectory();
        File::ensureDirectoryExists($directory);

        $timestamp = now()->format('Ymd-His');
        $rawPath = $directory.DIRECTORY_SEPARATOR.'pre-restore-'.$timestamp.'.dump';
        $this->executePgDump($rawPath);

        if ($this->crypto->isConfigured()) {
            $encPath = $rawPath.'.enc';
            $enc = $this->crypto->encryptFile($rawPath, $encPath);
            @unlink($rawPath);
            File::put($encPath.'.sha256', $enc['sha256'].'  '.basename($encPath).PHP_EOL);

            return basename($encPath);
        }

        $sha = $this->crypto->checksum($rawPath);
        File::put($rawPath.'.sha256', $sha.'  '.basename($rawPath).PHP_EOL);

        return basename($rawPath);
    }

    private function archiveAttachments(string $zipPath): void
    {
        $source = Storage::disk('local')->path('attachments');
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat arsip lampiran.');
        }

        if (is_dir($source)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                if ($file->isFile()) {
                    $zip->addFile(
                        $file->getPathname(),
                        'attachments/'.substr($file->getPathname(), strlen($source) + 1),
                    );
                }
            }
        }

        $zip->close();
    }

    private function pruneDaily(string $directory): void
    {
        $days = max(7, $this->settings->getInt(
            'backup_daily_retention_days',
            (int) config('sapa.backup.daily_retention_days', 30),
        ));
        $deadline = now()->subDays($days)->getTimestamp();

        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (! is_file($file)) {
                continue;
            }

            // Jangan menghapus snapshot pre-restore secara tergesa-gesa sebelum retensi.
            if (filemtime($file) < $deadline) {
                @unlink($file);
            }
        }
    }

    private function monthlyArchive(string $directory, string $dumpPath, string $zipPath): void
    {
        if (now()->day !== 1) {
            return;
        }

        $monthly = $directory.DIRECTORY_SEPARATOR.'monthly';
        File::ensureDirectoryExists($monthly);

        foreach ([$dumpPath, $dumpPath.'.sha256', $zipPath, $zipPath.'.sha256'] as $src) {
            if (is_file($src)) {
                @copy($src, $monthly.DIRECTORY_SEPARATOR.basename($src));
            }
        }

        $months = max(1, $this->settings->getInt(
            'backup_monthly_retention_months',
            (int) config('sapa.backup.monthly_retention_months', 3),
        ));
        $deadline = now()->subMonths($months)->getTimestamp();

        foreach (glob($monthly.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $deadline) {
                @unlink($file);
            }
        }
    }

    private function findExpectedSha256(string $filePath, string $safeName): ?string
    {
        $sidecar = $filePath.'.sha256';
        if (is_file($sidecar) && is_readable($sidecar)) {
            $line = trim((string) @file_get_contents($sidecar));
            if (preg_match('/^([a-f0-9]{64})\b/i', $line, $m) === 1) {
                return strtolower($m[1]);
            }
        }

        $run = BackupRun::query()
            ->where('db_filename', $safeName)
            ->whereNotNull('db_sha256')
            ->latest('backup_run_id')
            ->first();

        if ($run !== null) {
            return $run->db_sha256;
        }

        $attRun = BackupRun::query()
            ->where('attachments_filename', $safeName)
            ->whereNotNull('attachments_sha256')
            ->latest('backup_run_id')
            ->first();

        return $attRun?->attachments_sha256;
    }

    /**
     * @param  array<string, string>  $context
     */
    private function logSummary(string $message, array $context): void
    {
        $logPath = storage_path('logs/backup.log');
        File::ensureDirectoryExists(dirname($logPath));
        $line = now()->toIso8601String().' '.$message.' '.json_encode($context).PHP_EOL;
        File::append($logPath, $line);
    }
}
