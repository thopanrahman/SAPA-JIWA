<?php

namespace App\Providers;

use App\Contracts\MalwareScanner;
use App\Mail\GoogleAppsScriptTransport;
use App\Mail\ResendHttpTransport;
use App\Services\Malware\ClamAvSocketScanner;
use App\Services\Malware\ContentValidationMalwareScanner;
use App\Services\Malware\DisabledMalwareScanner;
use App\Services\SystemAlertService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MalwareScanner::class, function ($app): MalwareScanner {
            $config = (array) $app['config']->get('sapa.clamav', []);
            $enabled = (bool) ($config['enabled'] ?? false);

            if (! $enabled) {
                $scannerMode = strtolower(trim((string) $app['config']->get('sapa.malware_scanner_mode', 'clamav')));
                if ($scannerMode === 'content_validation') {
                    return new ContentValidationMalwareScanner;
                }

                return new DisabledMalwareScanner(
                    isProduction: $app->isProduction(),
                    allowBypassInNonProduction: (bool) ($config['allow_bypass_in_non_production'] ?? false),
                );
            }

            $socket = isset($config['socket']) && is_string($config['socket']) && trim($config['socket']) !== ''
                ? trim($config['socket'])
                : null;

            return new ClamAvSocketScanner(
                host: (string) ($config['host'] ?? '127.0.0.1'),
                port: (int) ($config['port'] ?? 3310),
                socket: $socket,
                connectTimeout: max(1, (int) ($config['connect_timeout'] ?? 5)),
                timeout: max(1, (int) ($config['timeout'] ?? 15)),
                chunkSize: max(4096, (int) ($config['chunk_size'] ?? 65536)),
                maxStreamBytes: max(1024, (int) ($config['max_stream_bytes'] ?? 15 * 1024 * 1024)),
                command: (string) ($config['command'] ?? 'zINSTREAM'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiters();
        $this->configureResendMailTransport();
        $this->configureGoogleAppsScriptMailTransport();

        // Catat kegagalan tugas terjadwal penting secara otomatis ke Pusat Kendala.
        Event::listen(ScheduledTaskFailed::class, function (ScheduledTaskFailed $event): void {
            try {
                $commandName = trim((string) ($event->task->description ?: $event->task->command ?: 'scheduled-task'));
                app(SystemAlertService::class)->recordSchedulerFailure(
                    $commandName,
                    $event->exception->getMessage(),
                );
            } catch (Throwable) {
                // Fail-safe: jangan menyebabkan error sekunder pada scheduler.
            }
        });
    }

    /**
     * Rate limiter per pengguna untuk endpoint sensitif agar lalu lintas sekolah
     * di belakang satu IP NAT bersama tidak saling memblokir pengguna normal.
     */
    private function configureRateLimiters(): void
    {
        $actorKey = static fn (Request $request): string => $request->user()
            ? 'user:'.$request->user()->user_id
            : 'ip:'.(string) $request->ip();

        // Pengiriman/edit pesan chat (30/menit) + batas unggah lampiran (15/menit).
        RateLimiter::for('chat-messages', function (Request $request) use ($actorKey): array {
            $key = $actorKey($request);
            $limits = [
                Limit::perMinute(30)->by('chat:'.$key),
            ];

            if ($request->hasFile('attachments')) {
                $limits[] = Limit::perMinute(15)->by('upload:'.$key);
            }

            return $limits;
        });

        // Unduh lampiran privat: mencegah scraping massal tanpa mengganggu pemakaian wajar.
        RateLimiter::for('chat-attachments-download', fn (Request $request): Limit => Limit::perMinute(60)->by('download:'.$actorKey($request)));

        // Pengiriman keluhan & cerita.
        RateLimiter::for('student-complaints', fn (Request $request): Limit => Limit::perMinutes(5, 10)->by('complaint:'.$actorKey($request)));

        // Kirim ulang tautan verifikasi: batasi per email + IP agar tidak menjadi
        // alat spam dan tetap memberi umpan balik yang jelas.
        RateLimiter::for('verification-resend', function (Request $request): array {
            $emailHash = substr(hash('sha256', Str::lower(trim((string) $request->input('email')))), 0, 16);
            $key = 'verification:'.$emailHash.'|'.(string) $request->ip();

            return [
                Limit::perMinute(3)->by($key),
                Limit::perHour(10)->by($key.':hour'),
            ];
        });

        // Impor massal roster CSV/XLSX (preview & konfirmasi).
        RateLimiter::for('roster-import', fn (Request $request): Limit => Limit::perMinutes(5, 10)->by('roster-import:'.$actorKey($request)));

        // Operasi tulis administratif Pengelola Sistem (akun, kelas, roster, status kendala).
        RateLimiter::for('admin-write', fn (Request $request): Limit => Limit::perMinute(60)->by('admin-write:'.$actorKey($request)));

        // Operasi tulis & ekspor Guru BK (kode aktivasi, pengumuman, motivasi, hapus siswa, ekspor).
        RateLimiter::for('counselor-write', fn (Request $request): Limit => Limit::perMinute(30)->by('counselor-write:'.$actorKey($request)));
    }

    /**
     * Daftarkan transport HTTPS Resend bawaan jika SDK resmi tidak terpasang,
     * sehingga `MAIL_MAILER=resend` dapat berjalan di lingkungan seperti Railway
     * Free/Trial/Hobby yang memblokir port SMTP keluar.
     */
    private function configureResendMailTransport(): void
    {
        if (class_exists(\Resend::class)) {
            return;
        }

        Mail::extend('resend', function (array $config): ResendHttpTransport {
            $apiKey = (string) ($config['key'] ?? config('services.resend.key') ?? '');

            if ($apiKey === '' && config('mail.mailers.smtp.username') === 'resend') {
                $apiKey = (string) (config('mail.mailers.smtp.password') ?? '');
            }

            return new ResendHttpTransport($apiKey);
        });
    }

    /**
     * Daftarkan transport email Google Apps Script + Gmail (`MAIL_MAILER=google_apps_script`).
     */
    private function configureGoogleAppsScriptMailTransport(): void
    {
        Mail::extend('google_apps_script', function (array $config): GoogleAppsScriptTransport {
            return new GoogleAppsScriptTransport(
                url: (string) ($config['url'] ?? config('services.google_apps_script.url') ?? ''),
                secret: (string) ($config['secret'] ?? config('services.google_apps_script.secret') ?? ''),
                timeout: (int) ($config['timeout'] ?? config('services.google_apps_script.timeout') ?? 15),
            );
        });
    }
}
