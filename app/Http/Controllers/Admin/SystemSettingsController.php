<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrivacyConsent;
use App\Models\User;
use App\Services\SystemSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pengelolaan pengaturan operasional dinamis (whitelist non-rahasia) dan
 * penampil konfigurasi teknis server read-only untuk Pengelola Sistem.
 *
 * Tidak pernah mengubah .env, APP_KEY, kredensial DB, trusted proxy, TLS, atau secret.
 */
class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettingsService $settings,
    ) {}

    public function index(): View
    {
        $databaseConnected = false;
        try {
            DB::connection()->getPdo();
            $databaseConnected = true;
        } catch (\Throwable) {
            $databaseConnected = false;
        }

        $policyVersion = (string) config('sapa.privacy_policy_version', '1.0');
        $totalActiveUsers = User::where('is_active', true)->count();
        $consentedActiveUsers = PrivacyConsent::query()
            ->where('policy_version', $policyVersion)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->distinct('user_id')
            ->count('user_id');

        $sessionAbsolute = (array) config('sapa.session_absolute_lifetime', []);
        $throttle = (array) config('sapa.login_throttle', []);
        $clamav = (array) config('sapa.clamav', []);
        $clamavEnabled = (bool) ($clamav['enabled'] ?? false);
        $clamavSocket = is_string($clamav['socket'] ?? null) ? trim($clamav['socket']) : '';
        $operational = $this->settings->all();

        return view('admin.settings.index', [
            'databaseConnected' => $databaseConnected,
            'settingsSchema' => $this->settings->schema(),
            'settingsValues' => $operational,
            'policyVersion' => $policyVersion,
            'totalActiveUsers' => $totalActiveUsers,
            'consentedActiveUsers' => $consentedActiveUsers,
            'pendingConsentUsers' => max(0, $totalActiveUsers - $consentedActiveUsers),
            'passwordPolicy' => [
                'min_length' => (int) config('sapa.password.min_length', 15),
                'max_bytes' => (int) config('sapa.password.max_bytes', 72),
            ],
            'clamavPolicy' => [
                'enabled' => $clamavEnabled,
                'transport' => $clamavSocket !== '' ? 'Unix Socket' : 'TCP Internal',
                'timeout' => (int) ($clamav['timeout'] ?? 15),
                'infected_action' => strtolower((string) ($clamav['infected_action'] ?? 'quarantine')) === 'delete'
                    ? 'Hapus Segera'
                    : 'Karantina Privat',
                'bypass_non_prod' => ! app()->isProduction() && (bool) ($clamav['allow_bypass_in_non_production'] ?? false),
            ],
            'sessionPolicy' => [
                'idle_minutes' => (int) config('session.lifetime', 30),
                'student_hours' => (int) round(((int) ($sessionAbsolute['student'] ?? 720)) / 60),
                'counselor_hours' => (int) round(((int) ($sessionAbsolute['counselor'] ?? 720)) / 60),
                'admin_hours' => (int) round(((int) ($sessionAbsolute['system_admin'] ?? 480)) / 60),
                'driver' => (string) config('session.driver', 'database'),
                'http_only' => (bool) config('session.http_only', true),
                'same_site' => (string) (config('session.same_site') ?? 'lax'),
                'secure_cookie' => config('session.secure'),
            ],
            'throttlePolicy' => [
                'max_attempts_per_minute' => (int) ($throttle['max_attempts_per_minute'] ?? 5),
                'failures_per_stage' => (int) ($throttle['failures_per_stage'] ?? 5),
                'lock_minutes' => (array) ($throttle['lock_minutes'] ?? [15, 30, 60]),
            ],
            'governancePolicy' => [
                'activation_ttl_days' => (int) config('sapa.activation_code.ttl_days', 7),
                'activation_length' => (int) config('sapa.activation_code.length', 12),
                'retention_years' => (int) config('sapa.retention.years_after_graduation', 1),
                'backup_daily_days' => (int) $operational['backup_daily_retention_days'],
                'backup_monthly_months' => (int) $operational['backup_monthly_retention_months'],
            ],
            'runtimeInfo' => [
                'app_env' => (string) config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'timezone' => (string) config('app.timezone'),
                'locale' => (string) config('app.locale'),
                'db_driver' => (string) config('database.default'),
                'queue_connection' => (string) config('queue.default'),
                'broadcast_connection' => (string) config('broadcasting.default'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'scheduledTasks' => [
                [
                    'command' => 'sapa:backup',
                    'schedule' => 'Setiap hari pukul '.$operational['backup_schedule_time'],
                    'purpose' => 'Backup database PostgreSQL dan arsip lampiran privat (termasuk enkripsi & arsip bulanan tanggal 1).',
                ],
                [
                    'command' => 'sapa:ops:check',
                    'schedule' => 'Setiap jam',
                    'purpose' => 'Mendeteksi jadwal backup terlewat dan kapasitas penyimpanan backup hampir penuh.',
                ],
                [
                    'command' => 'sapa:retention-notify',
                    'schedule' => 'Setiap hari pukul 07:00',
                    'purpose' => 'Memberi notifikasi ke Guru BK untuk data siswa lulus yang melewati masa retensi 1 tahun.',
                ],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSystemAdmin(), 403);

        $rules = [
            'upload_max_file_mb' => ['required', 'integer', 'min:1', 'max:10'],
            'upload_max_files' => ['required', 'integer', 'min:1', 'max:5'],
            'backup_daily_retention_days' => ['required', 'integer', 'min:7', 'max:365'],
            'backup_monthly_retention_months' => ['required', 'integer', 'min:1', 'max:24'],
            'backup_schedule_time' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'backup_missed_threshold_hours' => ['required', 'integer', 'min:12', 'max:168'],
            'backup_storage_warning_percent' => ['required', 'integer', 'min:50', 'max:95'],
            'alerts_dedup_window_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'alerts_notify_missed_backup' => ['nullable', 'boolean'],
            'alerts_notify_storage_warning' => ['nullable', 'boolean'],
        ];

        // Proteksi eksplisit: tolak perubahan secret/env server dari HTTP request.
        foreach (SystemSettingsService::prohibitedServerKeys() as $prohibited) {
            $rules[$prohibited] = ['prohibited'];
        }

        $validated = $request->validate($rules, [
            'upload_max_file_mb.max' => 'Batas ukuran lampiran tidak boleh melebihi 10 MB sesuai batas server.',
            'backup_schedule_time.regex' => 'Jam jadwal backup harus berformat 24 jam HH:MM (contoh: 01:00).',
        ]);

        // Checkbox boolean yang tidak dicentang ditafsirkan sebagai false.
        $validated['alerts_notify_missed_backup'] = $request->boolean('alerts_notify_missed_backup');
        $validated['alerts_notify_storage_warning'] = $request->boolean('alerts_notify_storage_warning');

        $changes = $this->settings->updateMany($validated, $request->user());

        if ($changes === []) {
            return back()->with('status', 'Tidak ada perubahan pada pengaturan operasional.');
        }

        $count = count($changes);

        return back()->with('status', "{$count} pengaturan operasional berhasil diperbarui dan dicatat pada Audit Log.");
    }
}
