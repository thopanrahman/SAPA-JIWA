<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ListBackups extends Command
{
    protected $signature = 'sapa:backup:list';

    protected $description = 'Daftar berkas backup SAPA JIWA';

    public function handle(): int
    {
        $directory = storage_path('app/'.config('sapa.backup.directory', 'backups'));

        if (! File::isDirectory($directory)) {
            $this->info('Belum ada backup.');

            return self::SUCCESS;
        }

        $files = collect(File::files($directory))
            ->filter(fn ($file): bool => in_array($file->getExtension(), ['dump', 'zip'], true))
            ->sortByDesc(fn ($file): int => $file->getMTime())
            ->values();

        if ($files->isEmpty()) {
            $this->info('Belum ada backup.');

            return self::SUCCESS;
        }

        $this->table(
            ['Berkas', 'Ukuran (MB)', 'Waktu'],
            $files->map(fn ($file): array => [
                $file->getFilename(),
                number_format($file->getSize() / 1024 / 1024, 2),
                date('d/m/Y H:i', $file->getMTime()),
            ])->all(),
        );

        return self::SUCCESS;
    }
}
