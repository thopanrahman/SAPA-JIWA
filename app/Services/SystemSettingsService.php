<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Layanan pengaturan operasional dinamis berbasis whitelist.
 *
 * Hanya mengelola parameter operasional non-rahasia dengan batas validasi aman
 * dan fallback ke config/sapa.php. Tidak pernah mengubah .env, APP_KEY,
 * kredensial database, trusted proxy, TLS, maupun secret lainnya.
 */
class SystemSettingsService
{
    /** @var array<string, mixed>|null */
    private ?array $cached = null;

    /**
     * Daftar parameter operasional yang diizinkan diubah melalui dashboard.
     *
     * @return array<string, array{
     *     type: 'integer'|'boolean'|'string',
     *     default: mixed,
     *     min?: int,
     *     max?: int,
     *     label: string,
     *     description: string,
     *     group: string,
     *     restart_note: string,
     * }>
     */
    public function schema(): array
    {
        return [
            'upload_max_file_mb' => [
                'type' => 'integer',
                'default' => 10,
                'min' => 1,
                'max' => 10,
                'label' => 'Batas Ukuran per Lampiran (MB)',
                'description' => 'Ukuran maksimal tiap berkas lampiran pesan (dibatasi maks 10 MB agar selaras dengan batas PHP/Nginx).',
                'group' => 'upload',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
            'upload_max_files' => [
                'type' => 'integer',
                'default' => 5,
                'min' => 1,
                'max' => 5,
                'label' => 'Jumlah Maksimal Lampiran per Pesan',
                'description' => 'Jumlah berkas yang dapat dilampirkan dalam satu pengiriman pesan (1 sampai 5 berkas).',
                'group' => 'upload',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
            'backup_daily_retention_days' => [
                'type' => 'integer',
                'default' => (int) config('sapa.backup.daily_retention_days', 30),
                'min' => 7,
                'max' => 365,
                'label' => 'Retensi Backup Harian (Hari)',
                'description' => 'Jumlah hari penyimpanan berkas backup harian sebelum pemangkasan otomatis pada eksekusi backup berikutnya.',
                'group' => 'backup',
                'restart_note' => 'Berlaku pada eksekusi backup berikutnya.',
            ],
            'backup_monthly_retention_months' => [
                'type' => 'integer',
                'default' => (int) config('sapa.backup.monthly_retention_months', 3),
                'min' => 1,
                'max' => 24,
                'label' => 'Retensi Arsip Bulanan (Bulan)',
                'description' => 'Jumlah bulan penyimpanan salinan arsip tanggal 1 tiap bulan.',
                'group' => 'backup',
                'restart_note' => 'Berlaku pada arsip bulanan berikutnya.',
            ],
            'backup_schedule_time' => [
                'type' => 'string',
                'default' => '01:00',
                'label' => 'Jam Jadwal Backup Harian (HH:MM)',
                'description' => 'Waktu eksekusi harian sapa:backup oleh Laravel Scheduler (format 24 jam, mis. 01:00).',
                'group' => 'backup',
                'restart_note' => 'Berlaku otomatis pada siklus scheduler berikutnya (memerlukan cron/systemd timer aktif; tidak perlu restart PHP-FPM).',
            ],
            'backup_missed_threshold_hours' => [
                'type' => 'integer',
                'default' => 26,
                'min' => 12,
                'max' => 168,
                'label' => 'Ambang Peringatan Jadwal Backup Terlewat (Jam)',
                'description' => 'Jika tidak ada backup berhasil dalam durasi jam ini, sistem memicu alert operasional.',
                'group' => 'alerts',
                'restart_note' => 'Berlaku langsung pada pemeriksaan kesehatan berikutnya.',
            ],
            'backup_storage_warning_percent' => [
                'type' => 'integer',
                'default' => 85,
                'min' => 50,
                'max' => 95,
                'label' => 'Ambang Peringatan Kapasitas Disk Backup (%)',
                'description' => 'Peringatan otomatis dipicu ketika pemakaian partisi penyimpanan backup mencapai persentase ini.',
                'group' => 'alerts',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
            'alerts_dedup_window_minutes' => [
                'type' => 'integer',
                'default' => (int) config('sapa.alerts.dedup_window_minutes', 30),
                'min' => 5,
                'max' => 1440,
                'label' => 'Jendela Deduplikasi Notifikasi Kendala (Menit)',
                'description' => 'Kendala otomatis identik dalam rentang waktu ini digabung agar tidak membanjiri dashboard.',
                'group' => 'alerts',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
            'alerts_notify_missed_backup' => [
                'type' => 'boolean',
                'default' => true,
                'label' => 'Aktifkan Alert Jadwal Backup Terlewat',
                'description' => 'Kirim notifikasi kendala otomatis ke Pengelola Sistem saat jadwal backup terlewat atau belum pernah berjalan.',
                'group' => 'alerts',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
            'alerts_notify_storage_warning' => [
                'type' => 'boolean',
                'default' => true,
                'label' => 'Aktifkan Alert Kapasitas Penyimpanan Hampir Penuh',
                'description' => 'Kirim notifikasi kendala otomatis bila kapasitas partisi backup melewati ambang batas.',
                'group' => 'alerts',
                'restart_note' => 'Berlaku langsung tanpa restart.',
            ],
        ];
    }

    /**
     * Daftar field sensitif yang dilarang mutlak diubah dari antarmuka web.
     *
     * @return list<string>
     */
    public static function prohibitedServerKeys(): array
    {
        return [
            'app_key',
            'app_env',
            'app_debug',
            'db_host',
            'db_database',
            'db_username',
            'db_password',
            'trusted_proxies',
            'reverb_app_secret',
            'backup_encryption_key',
            'mail_password',
            'session_secure_cookie',
            'clamav_enabled',
            'clamav_host',
            'clamav_port',
            'clamav_socket',
            'clamav_timeout',
            'clamav_connect_timeout',
            'clamav_allow_bypass_in_non_production',
            'clamav_infected_action',
        ];
    }

    /**
     * Mengembalikan seluruh nilai pengaturan aktif dengan fallback aman.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->cached !== null) {
            return $this->cached;
        }

        $schema = $this->schema();
        $values = [];
        foreach ($schema as $key => $meta) {
            $values[$key] = $meta['default'];
        }

        try {
            $rows = SystemSetting::query()->get();
            foreach ($rows as $row) {
                if (! array_key_exists($row->setting_key, $schema)) {
                    continue;
                }

                $values[$row->setting_key] = $this->castValue(
                    $row->setting_value,
                    $schema[$row->setting_key]['type'],
                    $schema[$row->setting_key]['default'],
                );
            }
        } catch (Throwable) {
            // Fallback aman bila tabel belum dimigrasi atau DB tidak dapat diakses.
        }

        return $this->cached = $values;
    }

    public function getInt(string $key, int $fallback): int
    {
        $all = $this->all();

        return isset($all[$key]) ? (int) $all[$key] : $fallback;
    }

    public function getBool(string $key, bool $fallback): bool
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? (bool) $all[$key] : $fallback;
    }

    public function getString(string $key, string $fallback): string
    {
        $all = $this->all();

        return isset($all[$key]) && is_string($all[$key]) && $all[$key] !== ''
            ? $all[$key]
            : $fallback;
    }

    /**
     * Menyimpan perubahan pengaturan operasional dan mencatat diff ke Audit Log.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function updateMany(array $validated, User $actor): array
    {
        $schema = $this->schema();
        $current = $this->all();
        $changes = [];

        DB::transaction(function () use ($schema, $current, $validated, $actor, &$changes): void {
            $now = now();

            foreach ($schema as $key => $meta) {
                if (! array_key_exists($key, $validated)) {
                    continue;
                }

                $newValue = $this->castValue($validated[$key], $meta['type'], $meta['default']);
                $oldValue = $current[$key];

                if ($newValue === $oldValue) {
                    continue;
                }

                $storedValue = match ($meta['type']) {
                    'boolean' => $newValue ? '1' : '0',
                    default => (string) $newValue,
                };

                SystemSetting::query()->updateOrCreate(
                    ['setting_key' => $key],
                    [
                        'setting_value' => $storedValue,
                        'value_type' => $meta['type'],
                        'updated_by_user_id' => $actor->user_id,
                        'updated_at' => $now,
                    ],
                );

                $changes[$key] = ['old' => $oldValue, 'new' => $newValue];
            }

            if ($changes !== []) {
                $auditMetadata = ['changed_keys' => array_keys($changes)];
                foreach ($changes as $key => $pair) {
                    $auditMetadata['old_'.$key] = $pair['old'];
                    $auditMetadata['new_'.$key] = $pair['new'];
                }

                AuditLogger::log(
                    'settings.updated',
                    $actor,
                    'system_settings',
                    'operational',
                    $auditMetadata,
                );
            }
        });

        $this->clearCache();

        return $changes;
    }

    public function clearCache(): void
    {
        $this->cached = null;
    }

    private function castValue(mixed $raw, string $type, mixed $default): mixed
    {
        if ($raw === null) {
            return $default;
        }

        return match ($type) {
            'integer' => is_numeric($raw) ? (int) $raw : (int) $default,
            'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $default,
            default => trim((string) $raw) !== '' ? trim((string) $raw) : (string) $default,
        };
    }
}
