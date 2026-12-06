<?php

namespace App\Services;

use App\Events\SystemAlertBroadcasted;
use App\Models\SystemAlert;
use App\Models\SystemAlertHistory;
use App\Models\User;
use App\Support\SafeBroadcast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Pusat deteksi, deduplikasi, pencatatan, dan penanganan kendala sistem SAPA JIWA.
 *
 * Seluruh operasi pencatatan kendala otomatis dilindungi guard anti-rekursi dan
 * fail-safe try/catch agar kegagalan pencatatan tidak pernah menimbulkan
 * kegagalan berantai pada aplikasi utama.
 */
class SystemAlertService
{
    private static bool $recording = false;

    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Memeriksa apakah sebuah exception termasuk kegagalan operasional yang perlu
     * dicatat sebagai kendala sistem (bukan error validasi, login biasa, atau 404).
     */
    public function shouldCaptureException(Throwable $exception): bool
    {
        $ignored = [
            ValidationException::class,
            AuthenticationException::class,
            AuthorizationException::class,
            ModelNotFoundException::class,
            ThrottleRequestsException::class,
            TokenMismatchException::class,
            HttpResponseException::class,
        ];

        foreach ($ignored as $class) {
            if ($exception instanceof $class) {
                return false;
            }
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return false;
        }

        return true;
    }

    /**
     * Menganalisis dan mencatat exception backend dari Exception Handler Laravel.
     */
    public function reportException(Throwable $exception, ?Request $request = null, ?User $user = null): ?SystemAlert
    {
        if (! $this->shouldCaptureException($exception)) {
            return null;
        }

        $routeName = $request?->route()?->getName();
        $httpMethod = $request?->getMethod();
        $path = $request ? '/'.ltrim($request->path(), '/') : null;
        $actor = $user ?? $request?->user();

        $classified = $this->classifyException($exception, $routeName, $path);
        $logRef = $this->writeSafeTechnicalLog($exception, $classified['category'], $classified['feature_name'], $routeName);

        $description = AlertSanitizer::safeExceptionDescription(
            exceptionClass: $exception::class,
            rawMessage: $exception->getMessage(),
            category: $classified['category'],
            featureName: $classified['feature_name'],
            isSensitiveCounselingRoute: $classified['is_sensitive_route'],
        );

        return $this->recordAutomatic([
            'category' => $classified['category'],
            'title' => $classified['title'],
            'description' => $description,
            'severity' => $classified['severity'],
            'feature_name' => $classified['feature_name'],
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => $actor?->user_id,
            'http_method' => $httpMethod,
            'route_name' => $routeName ?? AlertSanitizer::sanitizePath($path),
            'exception_class' => class_basename($exception),
            'log_reference' => $logRef,
            'fingerprint_key' => $classified['fingerprint_key'],
        ]);
    }

    /**
     * Mencatat kendala otomatis dengan deduplikasi dan fail-safe penuh.
     *
     * @param  array{
     *     category: string,
     *     title: string,
     *     description: string,
     *     severity: string,
     *     feature_name: string,
     *     affected_role?: string|null,
     *     reporter_user_id?: int|null,
     *     http_method?: string|null,
     *     route_name?: string|null,
     *     exception_class?: string|null,
     *     log_reference?: string|null,
     *     fingerprint_key?: string|null,
     * }  $data
     */
    public function recordAutomatic(array $data): ?SystemAlert
    {
        if (self::$recording) {
            return null;
        }

        self::$recording = true;

        try {
            $category = array_key_exists($data['category'], SystemAlert::categories())
                ? $data['category']
                : 'application';
            $severity = array_key_exists($data['severity'], SystemAlert::severities())
                ? $data['severity']
                : SystemAlert::SEVERITY_MEDIUM;
            $featureName = Str::limit(trim($data['feature_name']), 120, '');
            $exceptionClass = isset($data['exception_class']) ? Str::limit((string) $data['exception_class'], 180, '') : null;
            $fingerprintKey = (string) ($data['fingerprint_key'] ?? ($data['route_name'] ?? $featureName));

            $fingerprint = hash('sha256', implode('|', [
                $category,
                $featureName,
                $exceptionClass ?? 'none',
                $fingerprintKey,
            ]));

            $dedupMinutes = max(1, app(SystemSettingsService::class)->getInt(
                'alerts_dedup_window_minutes',
                (int) config('sapa.alerts.dedup_window_minutes', 30),
            ));

            $existing = SystemAlert::query()
                ->where('source', SystemAlert::SOURCE_AUTOMATIC)
                ->where('fingerprint', $fingerprint)
                ->whereNotIn('status', [SystemAlert::STATUS_RESOLVED, SystemAlert::STATUS_NO_ACTION])
                ->where('last_occurred_at', '>=', now()->subMinutes($dedupMinutes))
                ->orderByDesc('last_occurred_at')
                ->first();

            if ($existing !== null) {
                $existing = $this->incrementDuplicate($existing, $severity, $data['log_reference'] ?? null);
                $this->broadcastSafely($existing, isNew: false);

                return $existing;
            }

            $alert = DB::transaction(function () use ($data, $category, $severity, $featureName, $exceptionClass, $fingerprint): SystemAlert {
                $now = now();

                $alert = SystemAlert::create([
                    'reference_code' => $this->generateReferenceCode(),
                    'source' => SystemAlert::SOURCE_AUTOMATIC,
                    'category' => $category,
                    'title' => AlertSanitizer::sanitizeText($data['title'], 200),
                    'description' => AlertSanitizer::sanitizeText($data['description'], 1500),
                    'severity' => $severity,
                    'status' => SystemAlert::STATUS_NEW,
                    'fingerprint' => $fingerprint,
                    'occurrence_count' => 1,
                    'first_occurred_at' => $now,
                    'last_occurred_at' => $now,
                    'reporter_user_id' => $data['reporter_user_id'] ?? null,
                    'affected_role' => $data['affected_role'] ?? 'system',
                    'feature_name' => $featureName,
                    'http_method' => isset($data['http_method']) ? Str::limit((string) $data['http_method'], 10, '') : null,
                    'route_name' => isset($data['route_name']) ? Str::limit((string) $data['route_name'], 120, '') : null,
                    'exception_class' => $exceptionClass,
                    'log_reference' => isset($data['log_reference']) ? Str::limit((string) $data['log_reference'], 120, '') : null,
                ]);

                SystemAlertHistory::create([
                    'alert_id' => $alert->alert_id,
                    'actor_user_id' => null,
                    'action_type' => 'created',
                    'from_status' => null,
                    'to_status' => SystemAlert::STATUS_NEW,
                    'note' => 'Kendala terdeteksi otomatis oleh sistem.',
                    'created_at' => $now,
                ]);

                $this->notifications->systemAlertCreated($alert);

                $actor = isset($data['reporter_user_id']) ? User::find($data['reporter_user_id']) : null;
                AuditLogger::log(
                    'alert.created',
                    $actor,
                    'system_alerts',
                    (string) $alert->alert_id,
                    [
                        'reference_code' => $alert->reference_code,
                        'source' => $alert->source,
                        'category' => $alert->category,
                        'severity' => $alert->severity,
                        'feature_name' => $alert->feature_name,
                    ],
                );

                return $alert;
            });

            $this->broadcastSafely($alert, isNew: true);

            return $alert;
        } catch (Throwable $recordingError) {
            // Fail-safe mutlak: kegagalan mencatat kendala tidak boleh memperburuk request utama.
            try {
                Log::critical('Gagal mencatat system_alert ke database.', [
                    'error' => AlertSanitizer::sanitizeText($recordingError->getMessage(), 300),
                    'original_category' => $data['category'] ?? 'unknown',
                    'original_feature' => $data['feature_name'] ?? 'unknown',
                ]);
            } catch (Throwable) {
                // Abaikan bila logger juga tidak tersedia.
            }

            return null;
        } finally {
            self::$recording = false;
        }
    }

    /**
     * Mencatat laporan kendala manual dari Siswa atau Guru BK.
     *
     * Identitas dan role pelapor selalu diambil dari objek User yang terautentikasi.
     *
     * @param  array{category: string, title: string, description: string, feature_name: string, impact?: string|null, page_url?: string|null}  $data
     */
    public function reportManual(User $reporter, array $data): SystemAlert
    {
        $category = array_key_exists($data['category'], SystemAlert::manualCategories())
            ? $data['category']
            : 'other';

        $severity = match ($data['impact'] ?? 'medium') {
            'high' => SystemAlert::SEVERITY_HIGH,
            'low' => SystemAlert::SEVERITY_LOW,
            default => SystemAlert::SEVERITY_MEDIUM,
        };

        $alert = DB::transaction(function () use ($reporter, $data, $category, $severity): SystemAlert {
            $now = now();

            $alert = SystemAlert::create([
                'reference_code' => $this->generateReferenceCode(),
                'source' => SystemAlert::SOURCE_MANUAL,
                'category' => $category,
                'title' => AlertSanitizer::sanitizeText($data['title'], 200),
                'description' => AlertSanitizer::sanitizeText($data['description'], 2000),
                'severity' => $severity,
                'status' => SystemAlert::STATUS_NEW,
                'fingerprint' => null,
                'occurrence_count' => 1,
                'first_occurred_at' => $now,
                'last_occurred_at' => $now,
                'reporter_user_id' => $reporter->user_id,
                'affected_role' => $reporter->role,
                'feature_name' => AlertSanitizer::sanitizeText($data['feature_name'], 120),
                'http_method' => 'MANUAL',
                'route_name' => AlertSanitizer::sanitizePath($data['page_url'] ?? null),
                'exception_class' => null,
                'log_reference' => null,
            ]);

            SystemAlertHistory::create([
                'alert_id' => $alert->alert_id,
                'actor_user_id' => $reporter->user_id,
                'action_type' => 'created',
                'from_status' => null,
                'to_status' => SystemAlert::STATUS_NEW,
                'note' => 'Laporan kendala dikirim manual oleh '.($reporter->isCounselor() ? 'Guru BK' : 'Siswa').'.',
                'created_at' => $now,
            ]);

            $this->notifications->systemAlertCreated($alert);

            AuditLogger::log(
                'alert.reported',
                $reporter,
                'system_alerts',
                (string) $alert->alert_id,
                [
                    'reference_code' => $alert->reference_code,
                    'source' => $alert->source,
                    'category' => $alert->category,
                    'severity' => $alert->severity,
                    'feature_name' => $alert->feature_name,
                ],
            );

            return $alert;
        });

        $this->broadcastSafely($alert, isNew: true);

        return $alert;
    }

    /**
     * Pencatatan eksplisit kegagalan backup database atau arsip lampiran.
     */
    public function recordBackupFailure(string $stage, string $rawError, ?string $logReference = null): ?SystemAlert
    {
        $isDatabaseStage = ($stage === 'database');

        return $this->recordAutomatic([
            'category' => 'backup',
            'title' => $isDatabaseStage
                ? 'Backup database PostgreSQL gagal dijalankan'
                : 'Pembuatan arsip backup lampiran gagal',
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Proses backup tahap %s gagal: %s', $stage, $rawError),
                1200,
            ),
            'severity' => $isDatabaseStage ? SystemAlert::SEVERITY_CRITICAL : SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Backup & Pemulihan Data',
            'affected_role' => 'system',
            'exception_class' => 'BackupCommandFailure',
            'log_reference' => $logReference ?? 'backup.log#'.now()->format('Ymd-His'),
            'fingerprint_key' => 'backup.'.$stage,
        ]);
    }

    /**
     * Pencatatan eksplisit kegagalan proses restore database.
     */
    public function recordRestoreFailure(string $filename, string $rawError, ?User $actor = null): ?SystemAlert
    {
        return $this->recordAutomatic([
            'category' => 'backup',
            'title' => 'Pemulihan database (restore) gagal dijalankan',
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Proses restore dari berkas %s gagal: %s', basename($filename), $rawError),
                1200,
            ),
            'severity' => SystemAlert::SEVERITY_CRITICAL,
            'feature_name' => 'Backup & Pemulihan Data',
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => $actor?->user_id,
            'exception_class' => 'RestoreFailure',
            'log_reference' => 'backup.log#RESTORE-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'restore.failure',
        ]);
    }

    /**
     * Pencatatan kegagalan verifikasi integritas checksum / dekripsi arsip backup.
     */
    public function recordBackupIntegrityFailure(string $filename, string $reason, ?User $actor = null): ?SystemAlert
    {
        $safeFile = basename($filename);

        return $this->recordAutomatic([
            'category' => 'backup',
            'title' => 'Verifikasi integritas backup gagal: '.$safeFile,
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Verifikasi checksum atau dekripsi berkas %s gagal: %s', $safeFile, $reason),
                1200,
            ),
            'severity' => SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Backup & Pemulihan Data',
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => $actor?->user_id,
            'exception_class' => 'BackupIntegrityFailure',
            'log_reference' => 'backup.log#VERIFY-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'backup.integrity.'.$safeFile,
        ]);
    }

    /**
     * Pencatatan jadwal backup terlewat atau belum pernah berjalan.
     */
    public function recordMissedBackupSchedule(?\Illuminate\Support\Carbon $lastBackupAt, int $thresholdHours): ?SystemAlert
    {
        $title = $lastBackupAt === null
            ? 'Backup terjadwal belum pernah berjalan di server'
            : 'Jadwal backup harian terlewat (melebihi batas '.$thresholdHours.' jam)';

        $detail = $lastBackupAt === null
            ? 'Belum ditemukan berkas backup database yang valid. Pastikan Laravel Scheduler (cron/systemd timer) aktif.'
            : sprintf(
                'Backup database terakhir tercatat pada %s (melebihi ambang %d jam). Periksa status scheduler dan ruang disk backup.',
                $lastBackupAt->format('d/m/Y H:i'),
                $thresholdHours,
            );

        return $this->recordAutomatic([
            'category' => 'backup',
            'title' => $title,
            'description' => $detail,
            'severity' => SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Jadwal Backup Otomatis',
            'affected_role' => 'system',
            'exception_class' => 'MissedBackupSchedule',
            'log_reference' => 'ops-check#'.now()->format('Ymd-His'),
            'fingerprint_key' => 'backup.schedule.missed',
        ]);
    }

    /**
     * Pencatatan kapasitas partisi penyimpanan backup hampir penuh.
     */
    public function recordStorageCapacityWarning(float $usedPercent, int $freeBytes, int $thresholdPercent): ?SystemAlert
    {
        $freeMb = number_format($freeBytes / 1024 / 1024, 1);

        return $this->recordAutomatic([
            'category' => 'storage',
            'title' => sprintf('Kapasitas penyimpanan backup hampir penuh (%.1f%% terpakai)', $usedPercent),
            'description' => sprintf(
                'Pemakaian partisi direktori backup mencapai %.1f%% (ambang peringatan %d%%, sisa ruang %s MB). Segera periksa retensi backup atau perluas penyimpanan.',
                $usedPercent,
                $thresholdPercent,
                $freeMb,
            ),
            'severity' => $usedPercent >= 95.0 ? SystemAlert::SEVERITY_CRITICAL : SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Penyimpanan Backup',
            'affected_role' => 'system',
            'exception_class' => 'StorageCapacityWarning',
            'log_reference' => 'ops-check#DISK-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'storage.backup.capacity',
        ]);
    }

    /**
     * Pencatatan eksplisit kegagalan WebSocket / Laravel Reverb.
     */
    public function recordRealtimeFailure(string $eventClass, string $rawError): ?SystemAlert
    {
        return $this->recordAutomatic([
            'category' => 'realtime',
            'title' => 'Gangguan koneksi siaran realtime (Laravel Reverb)',
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Siaran event %s gagal terkirim ke Reverb: %s. Data tetap tersimpan di database.', class_basename($eventClass), $rawError),
                1000,
            ),
            'severity' => SystemAlert::SEVERITY_MEDIUM,
            'feature_name' => 'Layanan Realtime WebSocket',
            'affected_role' => 'system',
            'exception_class' => 'BroadcastFailure',
            'log_reference' => 'laravel.log#REVERB-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'reverb.broadcast',
        ]);
    }

    /**
     * Pencatatan eksplisit kegagalan scheduled task penting.
     */
    public function recordSchedulerFailure(string $commandName, string $rawError): ?SystemAlert
    {
        return $this->recordAutomatic([
            'category' => 'scheduler',
            'title' => 'Tugas terjadwal gagal: '.$commandName,
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Eksekusi terjadwal %s gagal: %s', $commandName, $rawError),
                1200,
            ),
            'severity' => str_contains($commandName, 'backup') ? SystemAlert::SEVERITY_CRITICAL : SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Laravel Scheduler',
            'affected_role' => 'system',
            'exception_class' => 'ScheduledTaskFailure',
            'log_reference' => 'laravel.log#SCHED-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'scheduler.'.$commandName,
        ]);
    }

    /**
     * Pencatatan eksplisit kegagalan penyimpanan berkas lampiran.
     */
    public function recordStorageFailure(string $operation, ?User $actor, string $rawError): ?SystemAlert
    {
        return $this->recordAutomatic([
            'category' => 'storage',
            'title' => 'Gagal menyimpan berkas lampiran pada penyimpanan privat',
            'description' => AlertSanitizer::sanitizeText(
                sprintf('Operasi penyimpanan (%s) gagal: %s', $operation, $rawError),
                800,
            ),
            'severity' => SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Lampiran Pesan',
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => $actor?->user_id,
            'exception_class' => 'StorageWriteFailure',
            'log_reference' => 'laravel.log#STR-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'storage.'.$operation,
        ]);
    }

    /**
     * Pencatatan operasional saat pemindai malware mendeteksi dan menolak lampiran berbahaya.
     *
     * Sengaja tidak menyimpan isi berkas, nama berkas asli, isi pesan konseling,
     * maupun tautan percakapan agar privasi siswa tetap terpisah dari Pengelola Sistem.
     */
    public function recordMalwareDetected(
        ?User $actor,
        string $quarantineId,
        string $extension,
        int $sizeBytes,
        string $quarantineAction,
    ): ?SystemAlert {
        $safeExt = preg_replace('/[^a-z0-9]/', '', strtolower($extension)) ?: 'unknown';
        $actionLabel = $quarantineAction === 'delete'
            ? 'dihapus segera dari penyimpanan sementara'
            : 'dipindahkan ke karantina privat terisolasi';

        return $this->recordAutomatic([
            'category' => 'attachment',
            'title' => 'Unggahan lampiran terindikasi malware ditolak sistem',
            'description' => sprintf(
                'Pemindai keamanan menolak unggahan berkas berekstensi .%s (%d byte) dan %s (referensi karantina: %s). Isi berkas dan konteks percakapan tidak dicatat demi privasi.',
                $safeExt,
                max(0, $sizeBytes),
                $actionLabel,
                AlertSanitizer::sanitizeText($quarantineId, 64),
            ),
            'severity' => SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Pemindaian Keamanan Lampiran',
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => null,
            'exception_class' => 'MalwareDetected',
            'log_reference' => 'laravel.log#'.$quarantineId,
            'fingerprint_key' => 'clamav.malware_detected.'.$safeExt,
        ]);
    }

    /**
     * Pencatatan operasional kegagalan layanan pemindaian malware (fail-closed).
     */
    public function recordMalwareScanFailure(string $scanStatus, ?string $rawReason, ?User $actor = null): ?SystemAlert
    {
        $safeStatus = preg_replace('/[^a-z0-9_]/', '', strtolower($scanStatus)) ?: 'error';
        $safeReason = AlertSanitizer::sanitizeText((string) ($rawReason ?? 'Pemindaian tidak dapat diselesaikan.'), 400);
        $isProductionDisabled = app()->isProduction() && ! (bool) config('sapa.clamav.enabled', false);

        return $this->recordAutomatic([
            'category' => 'attachment',
            'title' => match ($safeStatus) {
                'timeout' => 'Pemindaian malware ClamAV mengalami timeout (fail-closed)',
                'invalid_response' => 'Daemon ClamAV mengembalikan respons tidak valid (fail-closed)',
                'unavailable' => 'Layanan pemindai malware ClamAV tidak tersedia (fail-closed)',
                default => 'Pemindaian malware ClamAV mengalami kegagalan teknis (fail-closed)',
            },
            'description' => sprintf(
                'Unggahan lampiran ditolak sementara sesuai kebijakan fail-closed (status=%s): %s. Periksa status daemon clamd dan konfigurasi socket/jaringan internal.',
                $safeStatus,
                $safeReason,
            ),
            'severity' => $isProductionDisabled ? SystemAlert::SEVERITY_CRITICAL : SystemAlert::SEVERITY_HIGH,
            'feature_name' => 'Pemindaian Keamanan Lampiran',
            'affected_role' => $actor?->role ?? 'system',
            'reporter_user_id' => null,
            'exception_class' => 'MalwareScanFailure',
            'log_reference' => 'laravel.log#SCAN-'.now()->format('Ymd-His'),
            'fingerprint_key' => 'clamav.scan_failure.'.$safeStatus,
        ]);
    }

    /**
     * Menandai kendala sudah dibaca Pengelola Sistem (mencatat ke Audit Log sekali).
     */
    public function markRead(SystemAlert $alert, User $admin): SystemAlert
    {
        if ($alert->read_at !== null) {
            return $alert;
        }

        return DB::transaction(function () use ($alert, $admin): SystemAlert {
            $now = now();
            $alert->forceFill(['read_at' => $now])->save();

            SystemAlertHistory::create([
                'alert_id' => $alert->alert_id,
                'actor_user_id' => $admin->user_id,
                'action_type' => 'read',
                'from_status' => $alert->status,
                'to_status' => $alert->status,
                'note' => null,
                'created_at' => $now,
            ]);

            AuditLogger::log(
                'alert.read',
                $admin,
                'system_alerts',
                (string) $alert->alert_id,
                ['reference_code' => $alert->reference_code],
            );

            return $alert->fresh();
        });
    }

    /**
     * Menandai seluruh kendala yang belum dibaca sebagai sudah dibaca.
     */
    public function markAllRead(User $admin): int
    {
        $unreadIds = SystemAlert::query()->whereNull('read_at')->pluck('alert_id');

        if ($unreadIds->isEmpty()) {
            return 0;
        }

        $now = now();
        $updated = SystemAlert::query()->whereIn('alert_id', $unreadIds)->update(['read_at' => $now]);

        AuditLogger::log(
            'alert.read_all',
            $admin,
            'system_alerts',
            null,
            ['count' => $updated],
        );

        return $updated;
    }

    /**
     * Memperbarui status penanganan kendala + catatan opsional dan mencatat di Audit Log.
     */
    public function updateStatus(SystemAlert $alert, User $admin, string $newStatus, ?string $note = null): SystemAlert
    {
        $oldStatus = $alert->status;
        $cleanNote = is_string($note) && trim($note) !== ''
            ? AlertSanitizer::sanitizeText($note, 2000)
            : null;

        return DB::transaction(function () use ($alert, $admin, $oldStatus, $newStatus, $cleanNote): SystemAlert {
            $now = now();
            $isClosed = in_array($newStatus, [SystemAlert::STATUS_RESOLVED, SystemAlert::STATUS_NO_ACTION], true);

            $alert->forceFill([
                'status' => $newStatus,
                'handled_by_user_id' => $admin->user_id,
                'read_at' => $alert->read_at ?? $now,
                'resolved_at' => $isClosed ? $now : null,
                'resolution_notes' => $cleanNote ?? $alert->resolution_notes,
            ])->save();

            SystemAlertHistory::create([
                'alert_id' => $alert->alert_id,
                'actor_user_id' => $admin->user_id,
                'action_type' => 'status_changed',
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'note' => $cleanNote,
                'created_at' => $now,
            ]);

            $auditAction = match ($newStatus) {
                SystemAlert::STATUS_RESOLVED => 'alert.resolved',
                SystemAlert::STATUS_NO_ACTION => 'alert.dismissed',
                default => 'alert.status_changed',
            };

            AuditLogger::log(
                $auditAction,
                $admin,
                'system_alerts',
                (string) $alert->alert_id,
                [
                    'reference_code' => $alert->reference_code,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'has_note' => $cleanNote !== null,
                ],
            );

            return $alert->fresh(['reporter', 'handler', 'histories.actor']);
        });
    }

    /**
     * Menambahkan catatan penanganan tanpa mengubah status.
     */
    public function addNote(SystemAlert $alert, User $admin, string $note): SystemAlert
    {
        $cleanNote = AlertSanitizer::sanitizeText($note, 2000);

        return DB::transaction(function () use ($alert, $admin, $cleanNote): SystemAlert {
            $now = now();

            $alert->forceFill([
                'handled_by_user_id' => $admin->user_id,
                'read_at' => $alert->read_at ?? $now,
                'resolution_notes' => $cleanNote,
            ])->save();

            SystemAlertHistory::create([
                'alert_id' => $alert->alert_id,
                'actor_user_id' => $admin->user_id,
                'action_type' => 'note_added',
                'from_status' => $alert->status,
                'to_status' => $alert->status,
                'note' => $cleanNote,
                'created_at' => $now,
            ]);

            AuditLogger::log(
                'alert.note_added',
                $admin,
                'system_alerts',
                (string) $alert->alert_id,
                [
                    'reference_code' => $alert->reference_code,
                    'status' => $alert->status,
                ],
            );

            return $alert->fresh(['reporter', 'handler', 'histories.actor']);
        });
    }

    private function incrementDuplicate(SystemAlert $existing, string $incomingSeverity, ?string $logReference): SystemAlert
    {
        $weights = SystemAlert::severityWeights();
        $escalated = ($weights[$incomingSeverity] ?? 1) > ($weights[$existing->severity] ?? 1);
        $newCount = $existing->occurrence_count + 1;

        $updates = [
            'occurrence_count' => $newCount,
            'last_occurred_at' => now(),
        ];

        if ($logReference !== null && $logReference !== '') {
            $updates['log_reference'] = Str::limit($logReference, 120, '');
        }

        if ($escalated) {
            $updates['severity'] = $incomingSeverity;
            $updates['read_at'] = null;
        } elseif ($newCount % 10 === 0) {
            // Munculkan kembali perhatian tiap kelipatan 10 kejadian agar pengulangan serius terpantau.
            $updates['read_at'] = null;
        }

        $existing->forceFill($updates)->save();

        if ($escalated || $newCount === 2 || $newCount % 10 === 0) {
            SystemAlertHistory::create([
                'alert_id' => $existing->alert_id,
                'actor_user_id' => null,
                'action_type' => 'occurrence_incremented',
                'from_status' => $existing->status,
                'to_status' => $existing->status,
                'note' => sprintf('Kejadian identik terdeteksi berulang (total %d kali).', $newCount),
                'created_at' => now(),
            ]);
        }

        return $existing->fresh();
    }

    private function broadcastSafely(SystemAlert $alert, bool $isNew): void
    {
        $unreadCount = SystemAlert::query()->whereNull('read_at')->count();

        SafeBroadcast::dispatch(
            SystemAlertBroadcasted::fromAlert($alert, $isNew, $unreadCount),
        );
    }

    /**
     * @return array{category: string, feature_name: string, title: string, severity: string, fingerprint_key: string, is_sensitive_route: bool}
     */
    private function classifyException(Throwable $exception, ?string $routeName, ?string $path): array
    {
        $route = (string) ($routeName ?? '');
        $isSensitiveRoute = str_starts_with($route, 'messages.')
            || str_starts_with($route, 'attachments.')
            || str_starts_with($route, 'student.complaints.')
            || str_starts_with($route, 'student.conversation.')
            || str_starts_with($route, 'counselor.complaints.')
            || str_starts_with($route, 'counselor.conversations.')
            || str_starts_with($route, 'counselor.urgent.');

        // 1. Gangguan koneksi atau query database
        if ($exception instanceof QueryException || $exception instanceof PDOException) {
            $sqlState = (string) ($exception->getCode());
            $msg = strtolower($exception->getMessage());
            $isConnectionError = str_starts_with($sqlState, '08')
                || str_contains($msg, 'could not connect')
                || str_contains($msg, 'connection refused')
                || str_contains($msg, 'server closed the connection')
                || str_contains($msg, 'no connection to the server');

            if ($isConnectionError) {
                return [
                    'category' => 'database',
                    'feature_name' => 'Koneksi Basis Data PostgreSQL',
                    'title' => 'Koneksi database PostgreSQL gagal atau terputus',
                    'severity' => SystemAlert::SEVERITY_CRITICAL,
                    'fingerprint_key' => 'db.connection.'.$sqlState,
                    'is_sensitive_route' => $isSensitiveRoute,
                ];
            }

            $mapped = $this->mapRouteContext($route, $path);

            return [
                'category' => $mapped['category'] === 'application' ? 'database' : $mapped['category'],
                'feature_name' => $mapped['feature_name'],
                'title' => 'Kegagalan penyimpanan/query database pada '.$mapped['feature_name'],
                'severity' => SystemAlert::SEVERITY_HIGH,
                'fingerprint_key' => 'db.query.'.$mapped['category'].'.'.$sqlState,
                'is_sensitive_route' => $isSensitiveRoute,
            ];
        }

        // 2. Gangguan Broadcasting / Reverb
        if ($exception instanceof BroadcastException) {
            return [
                'category' => 'realtime',
                'feature_name' => 'Layanan Realtime WebSocket',
                'title' => 'Gangguan pengiriman siaran realtime Laravel Reverb',
                'severity' => SystemAlert::SEVERITY_MEDIUM,
                'fingerprint_key' => 'reverb.exception',
                'is_sensitive_route' => false,
            ];
        }

        // 3. Pemetaan modul berdasarkan route operasional
        $mapped = $this->mapRouteContext($route, $path);

        return [
            'category' => $mapped['category'],
            'feature_name' => $mapped['feature_name'],
            'title' => 'Kendala server pada '.$mapped['feature_name'],
            'severity' => $mapped['severity'],
            'fingerprint_key' => ($route !== '' ? $route : ($path ?? 'cli')).'.'.$exception->getCode(),
            'is_sensitive_route' => $isSensitiveRoute,
        ];
    }

    /**
     * @return array{category: string, feature_name: string, severity: string}
     */
    private function mapRouteContext(string $route, ?string $path): array
    {
        return match (true) {
            str_starts_with($route, 'messages.'),
            str_starts_with($route, 'student.conversation.'),
            str_starts_with($route, 'counselor.conversations.') => [
                'category' => 'messaging',
                'feature_name' => 'Percakapan & Pengiriman Pesan',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            str_starts_with($route, 'student.complaints.'),
            str_starts_with($route, 'counselor.complaints.'),
            str_starts_with($route, 'counselor.urgent.') => [
                'category' => 'messaging',
                'feature_name' => 'Layanan Keluhan Siswa',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            str_starts_with($route, 'attachments.') => [
                'category' => 'attachment',
                'feature_name' => 'Lampiran Pesan',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            str_starts_with($route, 'counselor.activation-codes.') => [
                'category' => 'activation_code',
                'feature_name' => 'Kode Aktivasi Kelas',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            str_starts_with($route, 'counselor.students.'),
            str_starts_with($route, 'admin.rosters.'),
            str_starts_with($route, 'admin.classes.') => [
                'category' => 'roster_class',
                'feature_name' => 'Manajemen Data Siswa & Kelas',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            str_starts_with($route, 'counselor.reports.') => [
                'category' => 'application',
                'feature_name' => 'Laporan Konseling Guru BK',
                'severity' => SystemAlert::SEVERITY_MEDIUM,
            ],
            str_starts_with($route, 'counselor.announcements.'),
            str_starts_with($route, 'counselor.motivations.'),
            str_starts_with($route, 'student.announcements.') => [
                'category' => 'application',
                'feature_name' => 'Pengumuman & Pesan Motivasi',
                'severity' => SystemAlert::SEVERITY_MEDIUM,
            ],
            str_starts_with($route, 'admin.') => [
                'category' => 'application',
                'feature_name' => 'Panel Pengelola Sistem',
                'severity' => SystemAlert::SEVERITY_HIGH,
            ],
            default => [
                'category' => 'application',
                'feature_name' => $path ? 'Endpoint '.AlertSanitizer::sanitizePath($path) : 'Layanan Aplikasi',
                'severity' => SystemAlert::SEVERITY_MEDIUM,
            ],
        };
    }

    private function writeSafeTechnicalLog(Throwable $exception, string $category, string $featureName, ?string $routeName): string
    {
        $ref = 'ERR-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(6));

        try {
            Log::error("[{$ref}] Kendala otomatis terdeteksi.", [
                'log_ref' => $ref,
                'category' => $category,
                'feature' => $featureName,
                'route' => $routeName,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
                'file' => basename($exception->getFile()).':'.$exception->getLine(),
            ]);
        } catch (Throwable) {
            // Abaikan jika log tidak dapat ditulis.
        }

        return 'laravel.log#'.$ref;
    }

    private function generateReferenceCode(): string
    {
        return 'ALT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
