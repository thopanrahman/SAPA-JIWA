<?php

namespace App\Console\Commands;

use App\Models\BackupRun;
use App\Services\BackupManagerService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Restore backup database PostgreSQL SAPA JIWA (mendukung .dump dan .dump.enc).
 *
 * Bersifat destruktif: mengganti isi database saat ini. Wajib memakai --force,
 * memverifikasi integritas/dekripsi sebelum restore, membuat snapshot pengaman
 * pra-restore, dan mencatat seluruh proses ke Audit Log & System Alerts.
 */
class RestoreBackup extends Command
{
    protected $signature = 'sapa:restore
        {file : Nama berkas .dump atau .dump.enc di folder backup}
        {--force : Konfirmasi menjalankan restore destruktif}
        {--no-pre-backup : Lewati snapshot pengaman sebelum restore}';

    protected $description = 'Restore database SAPA JIWA dari berkas backup (destruktif)';

    public function handle(BackupManagerService $manager): int
    {
        if (! $this->option('force')) {
            $this->error('Restore bersifat destruktif. Jalankan dengan --force hanya setelah prosedur restore disetujui.');
            $this->line('Contoh: php artisan sapa:restore sapa_jiwa-20261126-010000.dump.enc --force');

            return self::FAILURE;
        }

        $filename = (string) $this->argument('file');

        try {
            $manager->resolveSafeBackupPath($filename, allowAttachments: false);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        try {
            $run = $manager->restoreFromBackup(
                $filename,
                actor: null,
                triggerSource: 'cli',
                createPreRestoreBackup: ! (bool) $this->option('no-pre-backup'),
            );
        } catch (Throwable $exception) {
            $this->error('Restore gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($run->status !== BackupRun::STATUS_COMPLETED) {
            $this->error('Restore gagal: '.($run->error_summary ?: 'Periksa log dan Pusat Notifikasi Kendala.'));

            return self::FAILURE;
        }

        $this->warn('Restore selesai. Terapkan kembali deletion ledger sebelum layanan dibuka.');

        return self::SUCCESS;
    }
}
