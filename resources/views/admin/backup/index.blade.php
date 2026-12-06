@extends('layouts.app')

@section('title', 'Backup & Pemulihan Data | SAPA JIWA')
@section('topbar_title', 'Backup & Pemulihan Data')

@php
    $latestDb = $summary['latest_database'];
    $latestAtt = $summary['latest_attachments'];
    $rpoStatus = $summary['rpo_status'];
    $disk = $summary['disk'];
@endphp

@section('content')
<div class="space-y-6"
     x-data="adminBackupPage"
     data-is-locked="{{ $summary['is_locked'] ? '1' : '0' }}"
     data-no-backups="{{ $databaseBackups->isEmpty() ? '1' : '0' }}">
    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Backup &amp; Pemulihan Data
                </h1>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ match ($rpoStatus) {
                    'healthy' => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                    'stale' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300',
                    default => 'bg-rose-50 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300',
                } }}">
                    {{ $summary['rpo_label'] }}
                </span>
                @if ($summary['is_locked'])
                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800 ring-1 ring-sky-200 dark:bg-sky-950/60 dark:text-sky-200">
                        Proses Backup/Restore Sedang Berjalan
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pengelolaan pencadangan terenkripsi AES-256-GCM, verifikasi integritas SHA-256, status penyimpanan off-site, dan kontrol pemulihan data SAPA JIWA.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.backup.run') }}" @submit="startBackup">
                @csrf
                <button type="submit"
                        :disabled="backupDisabled"
                        class="inline-flex min-h-[40px] items-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:cursor-not-allowed disabled:opacity-60">
                    <span x-text="backupButtonText">Mulai Backup Sekarang</span>
                </button>
            </form>

            <a href="{{ route('admin.audit.ledger') }}"
               class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200">
                Deletion Ledger ({{ $deletionLedgerCount }} entri)
            </a>
        </div>
    </div>

    {{-- Strip Status Keamanan Backup (Jujur & Berbasis Konfigurasi Aktual) --}}
    <section aria-label="Status keamanan dan penyimpanan backup" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Enkripsi Backup (AES-256-GCM)</span>
            <p class="mt-1.5 text-sm font-bold {{ $summary['encryption_configured'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                {{ $summary['encryption_configured'] ? 'Aktif (Kunci dari Environment)' : 'Belum Diatur' }}
            </p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                Kunci hanya dibaca dari <code class="font-mono">SAPA_BACKUP_ENCRYPTION_KEY</code>.
            </p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Isolasi Lokasi Backup</span>
            <p class="mt-1.5 text-sm font-bold {{ $summary['is_separated'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                {{ $summary['is_separated'] ? 'Terpisah dari Aplikasi' : 'Masih di Dalam Direktori Aplikasi' }}
            </p>
            <p class="mt-0.5 truncate font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $summary['directory_label'] }}</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Penyimpanan Off-Site</span>
            <p class="mt-1.5 text-sm font-bold {{ $summary['offsite_configured'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                {{ $summary['offsite_configured'] ? 'Terkonfigurasi ('.$summary['offsite_driver'].')' : 'Belum Dikonfigurasi' }}
            </p>
            <p class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $summary['offsite_description'] }}</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Kapasitas Partisi Backup</span>
            <p class="font-heading mt-1.5 text-sm font-bold {{ ($disk['used_percent'] ?? 0) >= $summary['storage_warning_percent'] ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-white' }}">
                {{ $disk['used_percent'] !== null ? number_format($disk['used_percent'], 1).'% terpakai' : 'Tidak terdeteksi' }}
            </p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                Sisa {{ $disk['free_human'] }} | Ambang peringatan {{ $summary['storage_warning_percent'] }}%
            </p>
        </div>
    </section>

    {{-- Metrik Status Backup Aktual --}}
    <section aria-label="Status cadangan aktual" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Backup Database Terakhir</span>
            @if ($latestDb)
                <p class="font-mono mt-1.5 text-sm font-bold text-slate-900 dark:text-white">{{ $latestDb['modified_at']->format('d/m/Y H:i') }}</p>
                <p class="mt-0.5 truncate font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $latestDb['filename'] }} ({{ $latestDb['size_human'] }})</p>
            @else
                <p class="mt-1.5 text-sm font-bold text-rose-700 dark:text-rose-300">Belum tersedia</p>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Klik Mulai Backup atau jalankan sapa:backup</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Backup Lampiran Terakhir</span>
            @if ($latestAtt)
                <p class="font-mono mt-1.5 text-sm font-bold text-slate-900 dark:text-white">{{ $latestAtt['modified_at']->format('d/m/Y H:i') }}</p>
                <p class="mt-0.5 truncate font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $latestAtt['filename'] }} ({{ $latestAtt['size_human'] }})</p>
            @else
                <p class="mt-1.5 text-sm font-bold text-slate-700 dark:text-slate-300">Belum tersedia</p>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Tidak ditemukan berkas .zip / .zip.enc</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Berkas Tersimpan</span>
            <p class="font-heading mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                {{ $summary['daily_count'] + $summary['monthly_count'] }}
            </p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                {{ $summary['daily_count'] }} harian, {{ $summary['monthly_count'] }} bulanan
            </p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Jadwal &amp; Retensi Aktif</span>
            <p class="font-heading mt-1.5 text-sm font-bold text-slate-900 dark:text-white">Harian pukul {{ $summary['schedule_time'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                Harian {{ $summary['daily_retention_days'] }} hari | Bulanan {{ $summary['monthly_retention_months'] }} bulan
            </p>
        </div>
    </section>

    {{-- Riwayat Proses Backup & Restore (Tabel backup_runs) --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Proses Backup &amp; Restore</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Catatan status proses, pelaksana, ukuran, enkripsi, verifikasi integritas, dan sinkronisasi off-site.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu &amp; Sumber</th>
                        <th class="px-4 py-3">Operasi &amp; Pelaksana</th>
                        <th class="px-4 py-3">Berkas &amp; Integritas</th>
                        <th class="px-4 py-3">Off-Site</th>
                        <th class="px-5 py-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($runs as $run)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3">
                                <p class="font-mono text-[11px] font-semibold text-slate-900 dark:text-white">{{ $run->started_at?->format('d/m/Y H:i:s') ?? '-' }}</p>
                                <p class="text-[10px] uppercase text-slate-500 dark:text-slate-400">Sumber: {{ $run->trigger_source }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $run->operationLabel() }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $run->actor?->name ?? 'Scheduler / CLI' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-mono text-[11px] text-slate-800 dark:text-slate-200">{{ $run->db_filename ?? '-' }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    @if ($run->is_encrypted)
                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">AES-256-GCM</span>
                                    @endif
                                    @if ($run->checksum_verified)
                                        <span class="rounded bg-[#EDE5FA] px-1.5 py-0.5 text-[10px] font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">SHA-256 Valid</span>
                                    @endif
                                    @if ($run->error_summary)
                                        <span class="text-[11px] text-rose-700 dark:text-rose-300">{{ \Illuminate\Support\Str::limit($run->error_summary, 90) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-600 dark:text-slate-300">
                                {{ $run->offsiteStatusLabel() }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ match ($run->status) {
                                    'completed' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    'failed' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300',
                                    default => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/60 dark:text-sky-300',
                                } }}">
                                    {{ $run->statusLabel() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada riwayat proses backup atau restore tercatat pada tabel <code class="font-mono">backup_runs</code>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Daftar Berkas Backup & Panel Restore Terkontrol --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Daftar Riwayat Berkas Backup + Verifikasi Integritas --}}
        <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white lg:col-span-7 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                <div>
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Daftar Berkas Backup &amp; Verifikasi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Verifikasi memeriksa checksum SHA-256 dan kemampuan dekripsi tanpa mengubah database aktif.</p>
                </div>

                <div class="flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.backup.index') }}"
                       class="rounded-lg border px-2.5 py-1 font-semibold {{ $tier === '' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.backup.index', ['tier' => 'daily']) }}"
                       class="rounded-lg border px-2.5 py-1 font-semibold {{ $tier === 'daily' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                        Harian
                    </a>
                    <a href="{{ route('admin.backup.index', ['tier' => 'monthly']) }}"
                       class="rounded-lg border px-2.5 py-1 font-semibold {{ $tier === 'monthly' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                        Bulanan
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Nama Berkas</th>
                            <th class="px-4 py-3">Jenis &amp; Proteksi</th>
                            <th class="px-4 py-3">Ukuran</th>
                            <th class="px-5 py-3 text-right">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                        @forelse ($files as $file)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                                <td class="px-5 py-3">
                                    <p class="font-mono text-[11px] font-semibold text-slate-900 dark:text-white">{{ $file['filename'] }}</p>
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $file['tier_label'] }} | {{ $file['modified_at']->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-semibold {{ $file['type'] === 'database' ? 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200' }}">
                                        {{ $file['type_label'] }}
                                    </span>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @if ($file['has_checksum'])
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600 dark:bg-[#27273A] dark:text-slate-300">.sha256</span>
                                        @endif
                                        @if ($file['checksum_verified'])
                                            <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">Terverifikasi</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600 dark:text-slate-300">{{ $file['size_human'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.backup.verify') }}">
                                        @csrf
                                        <input type="hidden" name="backup_file" value="{{ $file['filename'] }}">
                                        <button type="submit"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#7138D3] hover:border-purple-300 hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-purple-300">
                                            Verifikasi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada berkas backup yang ditemukan pada kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Panel Restore Terkontrol & SOP --}}
        <div class="space-y-6 lg:col-span-5">
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Pemulihan Data (Restore) Terkontrol</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Khusus Pengelola Sistem dengan verifikasi integritas &amp; konfirmasi ganda.</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $summary['allow_web_restore'] ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200' }}">
                        {{ $summary['allow_web_restore'] ? 'Web Restore Aktif' : 'Web Restore Terkunci' }}
                    </span>
                </div>

                @if (! $summary['allow_web_restore'])
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-950 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
                        <p class="font-semibold">Pengaman Produksi Aktif (SAPA_BACKUP_ALLOW_WEB_RESTORE=false)</p>
                        <p class="mt-1">
                            Formulir ini tetap memverifikasi integritas/dekripsi berkas dan mencatat audit, tetapi eksekusi penimpaan database langsung via HTTP dikunci. Untuk pemulihan produksi, jalankan prosedur pemeliharaan melalui CLI: <code class="font-mono">php artisan sapa:restore &lt;berkas&gt; --force</code>.
                        </p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.backup.restore') }}" class="mt-4 space-y-3 text-xs" @submit="startRestore">
                    @csrf

                    <div>
                        <label for="restore-file" class="block font-semibold text-slate-700 dark:text-slate-200">Pilih Berkas Backup Database</label>
                        <select id="restore-file" name="backup_file" required
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                            <option value="">Pilih berkas .dump / .dump.enc...</option>
                            @foreach ($databaseBackups as $dbFile)
                                <option value="{{ $dbFile['filename'] }}" @selected(old('backup_file') === $dbFile['filename'])>
                                    {{ $dbFile['filename'] }} ({{ $dbFile['size_human'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="restore-password" class="block font-semibold text-slate-700 dark:text-slate-200">Konfirmasi Password Pengelola Sistem</label>
                        <input id="restore-password" type="password" name="current_password" required autocomplete="current-password"
                               class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                    </div>

                    <div>
                        <label for="restore-phrase" class="block font-semibold text-slate-700 dark:text-slate-200">
                            Ketik <code class="font-mono text-rose-700 dark:text-rose-300">RESTORE DATABASE</code>
                        </label>
                        <input id="restore-phrase" type="text" name="confirm_phrase" required placeholder="RESTORE DATABASE"
                               class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                    </div>

                    <label class="flex items-start gap-2 rounded-lg border border-slate-200/80 bg-slate-50/80 p-2.5 text-[11px] text-slate-700 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                        <input type="checkbox" name="confirm_maintenance" value="1" required class="mt-0.5 rounded border-slate-300 text-[#7138D3]">
                        <span>Saya memahami pemulihan bersifat destruktif, memerlukan jendela pemeliharaan/persetujuan operasional, dan wajib menerapkan ulang <strong>Deletion Ledger ({{ $deletionLedgerCount }} entri)</strong>.</span>
                    </label>

                    <button type="submit"
                            :disabled="restoreDisabled"
                            class="inline-flex min-h-[40px] w-full items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-rose-800 disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-text="restoreButtonText">Verifikasi &amp; Ajukan Restore</span>
                    </button>
                </form>
            </section>

            {{-- Log Ringkas Backup --}}
            <section class="rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Log Ringkas Backup</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Sumber: <code class="font-mono text-[11px]">storage/logs/backup.log</code></p>
                </div>

                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto px-5 py-2 text-xs dark:divide-[#27273A]">
                    @forelse ($summary['logs'] as $logEntry)
                        <div class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $logEntry['message'] }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ match ($logEntry['status']) {
                                    'success' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    'failed' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300',
                                } }}">
                                    {{ $logEntry['status'] === 'success' ? 'Berhasil' : ($logEntry['status'] === 'failed' ? 'Gagal' : 'Info') }}
                                </span>
                            </div>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $logEntry['timestamp'] ? $logEntry['timestamp']->format('d/m/Y H:i:s') : '-' }}
                            </p>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-500 dark:text-slate-400">
                            Berkas <code class="font-mono">backup.log</code> belum memiliki catatan.
                        </p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    {{-- Notifikasi Kegagalan Backup Terdeteksi --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Notifikasi Kegagalan &amp; Peringatan Backup</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kegagalan backup, restore, integritas, dan jadwal terlewat yang tercatat pada Pusat Notifikasi Kendala.</p>
            </div>
            <a href="{{ route('admin.alerts.index', ['category' => 'backup']) }}"
               class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                Lihat Semua di Pusat Kendala
            </a>
        </div>
        <div class="divide-y divide-slate-100 px-5 py-2 text-xs dark:divide-[#27273A]">
            @forelse ($backupFailureAlerts as $alert)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ $alert->reference_code }}</span>
                            <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-800 dark:bg-rose-950/70 dark:text-rose-200">{{ $alert->severityLabel() }}</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-[#27273A] dark:text-slate-200">{{ $alert->statusLabel() }}</span>
                        </div>
                        <p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $alert->title }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Terakhir terjadi: {{ $alert->last_occurred_at?->format('d/m/Y H:i:s') }} ({{ $alert->occurrence_count }}x)</p>
                    </div>
                    <a href="{{ route('admin.alerts.show', $alert) }}"
                       class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:text-purple-300 dark:hover:bg-[#27273A]">
                        Periksa
                    </a>
                </div>
            @empty
                <p class="py-6 text-center text-slate-500 dark:text-slate-400">
                    Tidak ada kegagalan atau peringatan backup yang tercatat pada Pusat Notifikasi Kendala.
                </p>
            @endforelse
        </div>
    </section>

    {{-- Riwayat Audit Backup/Restore --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Backup &amp; Restore pada Audit Log</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Catatan permanen <code class="font-mono">backup.*</code> dan <code class="font-mono">restore.*</code> pada tabel <code class="font-mono">audit_logs</code>.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tindakan</th>
                        <th class="px-5 py-3 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($restoreAuditLogs as $log)
                        <tr>
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500">{{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">{{ $log->actor?->name ?? 'Sistem / CLI' }}</td>
                            <td class="px-4 py-3 font-mono text-[#7138D3] dark:text-purple-300">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-right">{{ $log->result }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada catatan backup atau pemulihan pada tabel audit log.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
