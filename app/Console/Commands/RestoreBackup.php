<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Restore backup database.
 *
 * Bersifat destruktif: mengganti isi database saat ini. Wajib memakai --force
 * dan hanya dijalankan Pengelola Sistem sesuai prosedur. Setelah restore,
 * deletion ledger harus diterapkan kembali sebelum layanan dibuka.
 */
class RestoreBackup extends Command
{
    protected $signature = 'sapa:restore {file : Nama berkas .dump di folder backup} {--force : Konfirmasi menjalankan restore destruktif}';

    protected $description = 'Restore database SAPA JIWA dari berkas backup (destruktif)';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Restore bersifat destruktif. Jalankan dengan --force hanya setelah prosedur restore disetujui.');
            $this->line('Contoh: php artisan sapa:restore sapa_jiwa-20261112-010000.dump --force');

            return self::FAILURE;
        }

        $directory = storage_path('app/'.config('sapa.backup.directory', 'backups'));
        $path = $directory.'/'.basename((string) $this->argument('file'));

        if (! File::exists($path)) {
            $this->error('Berkas backup tidak ditemukan: '.basename($path));

            return self::FAILURE;
        }

        $connection = config('database.connections.pgsql');

        $result = Process::env(['PGPASSWORD' => (string) $connection['password']])
            ->timeout(1800)
            ->run([
                (string) config('sapa.backup.pg_restore'),
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-privileges',
                '--dbname='.$connection['database'],
                '--host='.$connection['host'],
                '--port='.(string) $connection['port'],
                '--username='.$connection['username'],
                $path,
            ]);

        if (! $result->successful()) {
            $this->error('Restore gagal.');
            $this->line($result->errorOutput());

            return self::FAILURE;
        }

        $this->warn('Restore selesai. Terapkan kembali deletion ledger sebelum layanan dibuka.');

        return self::SUCCESS;
    }
}
