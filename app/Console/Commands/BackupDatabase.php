<?php

namespace App\Console\Commands;

use App\Models\BackupRun;
use App\Services\BackupCryptoService;
use App\Services\BackupManagerService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Backup harian database PostgreSQL dan lampiran privat SAPA JIWA.
 *
 * Mendukung enkripsi AES-256-GCM (via SAPA_BACKUP_ENCRYPTION_KEY), checksum
 * SHA-256, verifikasi integritas, pemisahan direktori backup, dan driver
 * sinkronisasi off-site yang dapat dikonfigurasi.
 */
class BackupDatabase extends Command
{
    protected $signature = 'sapa:backup {--dry-run : Tampilkan rencana tanpa menjalankan}';

    protected $description = 'Backup database PostgreSQL dan lampiran privat SAPA JIWA';

    public function handle(BackupManagerService $manager, BackupCryptoService $crypto): int
    {
        $connection = config('database.connections.pgsql');
        $directory = $manager->backupDirectory();
        $timestamp = now()->format('Ymd-His');
        $pgDump = (string) config('sapa.backup.pg_dump', 'pg_dump');
        $encrypted = $crypto->isConfigured();
        $ext = $encrypted ? '.enc' : '';

        $command = [
            $pgDump,
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--dbname='.$connection['database'],
            '--host='.$connection['host'],
            '--port='.(string) $connection['port'],
            '--username='.$connection['username'],
            '--file=<backup>.dump',
        ];

        if ($this->option('dry-run')) {
            $this->line('Rencana backup:');
            $this->line('  database  : '.implode(' ', $command));
            $this->line('  lampiran  : '.$directory.'/attachments-'.$timestamp.'.zip'.$ext);
            $this->line('  folder    : '.$directory.' ('.($manager->isSeparatedFromApp() ? 'terpisah dari aplikasi' : 'di dalam direktori aplikasi').')');
            $this->line('  enkripsi  : '.($encrypted ? BackupCryptoService::ALGORITHM.' (aktif)' : 'belum dikonfigurasi'));
            $this->line('  off-site  : '.$manager->offsiteStore()->targetDescription());

            return self::SUCCESS;
        }

        try {
            $run = $manager->runBackup(null, 'cli');
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($run->status !== BackupRun::STATUS_COMPLETED) {
            $this->error('Backup gagal: '.($run->error_summary ?: 'Periksa log dan Pusat Notifikasi Kendala.'));

            return self::FAILURE;
        }

        $this->info('Backup selesai: '.$run->db_filename.' (terenkripsi: '.($run->is_encrypted ? 'ya' : 'tidak').', off-site: '.$run->offsite_status.')');

        return self::SUCCESS;
    }
}
