@extends('layouts.app')

@section('title', 'Ringkasan Sistem | Dashboard Pengelola SAPA JIWA')
@section('topbar_title', 'Ringkasan Sistem')

@php
    use App\Services\AuditPresenter;

    $studentCount = (int) ($usersByRole['student'] ?? 0);
    $counselorCount = (int) ($usersByRole['counselor'] ?? 0);
    $adminCount = (int) ($usersByRole['system_admin'] ?? 0);
    $latestDbBackup = $backupSummary['latest_database'];
    $rpoStatus = $backupSummary['rpo_status'];

    $attentionItems = collect([
        [
            'count' => $openAlertsCount,
            'label' => 'Kendala sistem belum diselesaikan',
            'desc' => $criticalHighOpenAlertsCount > 0
                ? "{$criticalHighOpenAlertsCount} di antaranya berstatus Critical atau High dan perlu diperiksa segera."
                : 'Kejadian kendala otomatis maupun laporan manual yang masih terbuka.',
            'url' => route('admin.alerts.index', ['status' => 'open']),
            'severity' => 'rose',
        ],
        [
            'count' => $rosterAccountMismatches,
            'label' => 'Ketidaksesuaian status roster dan akun siswa',
            'desc' => 'Status aktif/nonaktif akun tidak sinkron dengan status roster resmi.',
            'url' => route('admin.rosters.index', ['account' => 'mismatch']),
            'severity' => 'rose',
        ],
        [
            'count' => $unverifiedUsersCount,
            'label' => 'Akun belum menyelesaikan verifikasi email',
            'desc' => 'Akun tidak dapat mengakses layanan sebelum verifikasi email selesai.',
            'url' => route('admin.users.index', ['verified' => 'unverified']),
            'severity' => 'amber',
        ],
        [
            'count' => $mustChangePasswordCount,
            'label' => 'Akun wajib mengganti password awal',
            'desc' => 'Umumnya akun Guru BK baru yang belum melakukan login pertama.',
            'url' => route('admin.users.index', ['password_pending' => 1]),
            'severity' => 'amber',
        ],
        [
            'count' => $inactiveUsersCount,
            'label' => 'Akun berstatus nonaktif',
            'desc' => 'Akses login dikunci. Periksa kembali jika perlu pengaktifan ulang.',
            'url' => route('admin.users.index', ['status' => 'inactive']),
            'severity' => 'slate',
        ],
        [
            'count' => $graduatedExpiredRetentionCount,
            'label' => 'Siswa lulus melewati masa retensi 1 tahun (masih punya akun)',
            'desc' => 'Keputusan penghapusan permanen tetap berada di wewenang Guru BK.',
            'url' => route('admin.rosters.index', ['status' => 'graduated']),
            'severity' => 'slate',
        ],
    ]);

    $activeAttentionCount = $attentionItems->sum('count');
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header Operasional & Pintasan Cepat --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                Ringkasan Operasional Sistem
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pemantauan akun, data induk sekolah, jejak audit, dan kesiapan cadangan data SAPA JIWA.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.alerts.index') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Notifikasi Kendala</span>
                @if ($unreadAlertsCount > 0)
                    <span class="rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $unreadAlertsCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.audit.index') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                </svg>
                <span>Buka Audit Log</span>
            </a>

            <a href="{{ route('admin.rosters.import') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Impor Roster</span>
            </a>

            <a href="{{ route('admin.users.create') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#11111B]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Guru BK</span>
            </a>
        </div>
    </div>

    {{-- Strip Metrik Operasional (Setiap Kartu Menavigasi ke Halaman Terkait) --}}
    <section aria-label="Metrik utama sistem" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- 1. Total Akun Siswa --}}
        <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-5 transition hover:border-[#7138D3]/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:border-purple-500/60">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Akun Siswa</span>
                <span class="rounded-md bg-[#EDE5FA] px-2 py-0.5 text-[11px] font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                    {{ $activeStudentAccounts }} aktif
                </span>
            </div>
            <p class="font-heading mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $studentCount }}</p>
            <p class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $inactiveStudentAccounts }} nonaktif</span>
                <span class="font-semibold text-[#7138D3] group-hover:underline dark:text-purple-300">Kelola akun</span>
            </p>
        </a>

        {{-- 2. Total Akun Guru BK --}}
        <a href="{{ route('admin.users.index', ['role' => 'counselor']) }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-5 transition hover:border-[#7138D3]/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:border-purple-500/60">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Akun Guru BK</span>
                <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {{ $activeCounselorAccounts }} aktif
                </span>
            </div>
            <p class="font-heading mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $counselorCount }}</p>
            <p class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $counselorPendingPassword }} tunggu ganti sandi</span>
                <span class="font-semibold text-[#7138D3] group-hover:underline dark:text-purple-300">Daftar BK</span>
            </p>
        </a>

        {{-- 3. Total Kelas Terdaftar --}}
        <a href="{{ route('admin.classes.index') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-5 transition hover:border-[#7138D3]/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:border-purple-500/60">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kelas Terdaftar</span>
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-[#27273A] dark:text-slate-200">
                    {{ $activeClassesCount }} aktif
                </span>
            </div>
            <p class="font-heading mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $totalClasses }}</p>
            <p class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $inactiveClassesCount }} nonaktif</span>
                <span class="font-semibold text-[#7138D3] group-hover:underline dark:text-purple-300">Lihat kelas</span>
            </p>
        </a>

        {{-- 4. Data Induk Roster Siswa --}}
        <a href="{{ route('admin.rosters.index') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-5 transition hover:border-[#7138D3]/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:border-purple-500/60">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Roster Siswa Resmi</span>
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-[#27273A] dark:text-slate-200">
                    {{ $linkedRosters }} terhubung
                </span>
            </div>
            <p class="font-heading mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $totalRosters }}</p>
            <p class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $unlinkedActiveRosters }} aktif belum aktivasi</span>
                <span class="font-semibold text-[#7138D3] group-hover:underline dark:text-purple-300">Periksa roster</span>
            </p>
        </a>
    </section>

    {{-- Baris Status Infrastruktur Nyata: Koneksi Database & Status Backup Terakhir --}}
    <section aria-label="Status infrastruktur dan cadangan data" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Status Database --}}
        <div class="rounded-xl border border-slate-200/80 bg-white p-5 lg:col-span-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Kondisi Koneksi Database</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pemeriksaan langsung PDO PostgreSQL saat halaman dimuat.</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $databaseConnected ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/60' : 'bg-rose-50 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800/60' }}">
                    <span class="h-2 w-2 rounded-full {{ $databaseConnected ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-hidden="true"></span>
                    {{ $databaseConnected ? 'Database Terhubung' : 'Database Gagal' }}
                </span>
            </div>

            <div class="mt-4 rounded-lg border border-slate-100 bg-slate-50/80 p-3 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                <p class="font-medium text-slate-800 dark:text-slate-100">
                    Driver aktif: <span class="font-mono">{{ config('database.default') }}</span> | Total akun: {{ $totalUsers }} ({{ $adminCount }} Pengelola)
                </p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Status ini hanya memeriksa koneksi database, bukan seluruh layanan.
                </p>
            </div>
        </div>

        {{-- Status Backup Terakhir --}}
        <div class="rounded-xl border border-slate-200/80 bg-white p-5 lg:col-span-7 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Status Backup Terakhir</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Membaca berkas aktual di <code class="font-mono text-[11px]">{{ $backupSummary['directory_label'] }}</code> (target RPO 24 jam).
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ match ($rpoStatus) {
                        'healthy' => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/60',
                        'stale' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800/60',
                        default => 'bg-rose-50 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800/60',
                    } }}">
                        {{ $backupSummary['rpo_label'] }}
                    </span>
                    <a href="{{ route('admin.backup.index') }}"
                       class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:text-purple-300 dark:hover:bg-[#27273A]">
                        Detail Backup
                    </a>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3 text-xs">
                <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Dump Database Terakhir</span>
                    @if ($latestDbBackup)
                        <p class="mt-1 font-mono text-xs font-semibold text-slate-900 dark:text-white">
                            {{ $latestDbBackup['modified_at']->format('d/m/Y H:i') }}
                        </p>
                        <p class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $latestDbBackup['size_human'] }}</p>
                    @else
                        <p class="mt-1 font-semibold text-rose-700 dark:text-rose-300">Belum tersedia</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Jalankan <code class="font-mono">sapa:backup</code></p>
                    @endif
                </div>

                <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Arsip Tersimpan</span>
                    <p class="mt-1 font-heading text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $backupSummary['daily_count'] }} harian, {{ $backupSummary['monthly_count'] }} bulanan
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Retensi {{ $backupSummary['daily_retention_days'] }} hari / {{ $backupSummary['monthly_retention_months'] }} bulan
                    </p>
                </div>

                <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Deletion Ledger</span>
                    <p class="mt-1 font-heading text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $deletionLedgerCount }} entri
                    </p>
                    <a href="{{ route('admin.audit.ledger') }}" class="mt-0.5 inline-block text-[11px] font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                        Periksa sebelum restore
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Baris Fokus Utama: Aktivitas Audit Terbaru (Kiri 7) & Perhatian Administratif (Kanan 5) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Aktivitas Audit Terbaru --}}
        <section class="flex flex-col rounded-xl border border-slate-200/80 bg-white lg:col-span-7 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                <div>
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Aktivitas Audit Terbaru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $auditTodayCount }} peristiwa tercatat hari ini. Log bersifat append-only dan tidak dapat diubah.
                    </p>
                </div>
                <a href="{{ route('admin.audit.index') }}"
                   class="rounded-lg bg-[#EDE5FA] px-3 py-1.5 text-xs font-semibold text-[#5B21B6] transition hover:bg-purple-200/70 dark:bg-purple-950/60 dark:text-purple-200 dark:hover:bg-purple-900/60">
                    Seluruh Audit Log
                </a>
            </div>

            <div class="flex-1 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-4 py-3">Pelaku</th>
                            <th class="px-4 py-3">Tindakan</th>
                            <th class="px-4 py-3 text-right">Hasil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                        @forelse ($recentActivities as $log)
                            @php
                                $resLower = strtolower((string) ($log->result ?? 'success'));
                                $isFailed = in_array($resLower, ['failed', 'failure', 'error', 'denied', 'rejected'], true);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $log->occurred_at?->format('d/m H:i:s') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $log->actor?->name ?? 'Sistem Otomatis' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ AuditPresenter::roleLabel($log->actor?->role) }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800 dark:text-slate-200">{{ AuditPresenter::actionLabel($log->action) }}</p>
                                    <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $log->action }}
                                        @if ($log->target_type)
                                            | {{ $log->target_type }}@if ($log->target_id)#{{ $log->target_id }}@endif
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isFailed ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                                        {{ $log->result ?? 'success' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada aktivitas yang tercatat pada audit log.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Hal Administratif yang Memerlukan Perhatian --}}
        <section class="flex flex-col rounded-xl border border-slate-200/80 bg-white lg:col-span-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                <div>
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Perlu Perhatian Administratif</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Indikator konsistensi akun dan data induk dari database.</p>
                </div>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $activeAttentionCount > 0 ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                    {{ $activeAttentionCount }} item
                </span>
            </div>

            <div class="divide-y divide-slate-100 px-5 py-2 dark:divide-[#27273A]">
                @foreach ($attentionItems as $item)
                    <a href="{{ $item['url'] }}"
                       class="flex items-start justify-between gap-3 py-3.5 transition hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:hover:text-purple-300">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white">{{ $item['label'] }}</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $item['desc'] }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center justify-center rounded-lg px-2.5 py-1 font-mono text-xs font-bold tabular-nums {{ $item['count'] > 0 ? ($item['severity'] === 'rose' ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300' : ($item['severity'] === 'amber' ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200')) : 'bg-slate-50 text-slate-400 dark:bg-[#14121F] dark:text-slate-500' }}">
                            {{ $item['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Baris Bawah: Jejak Aktivitas Pengelola & Batas Kewenangan Privasi --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Aktivitas Pengelola Sistem --}}
        <section class="rounded-xl border border-slate-200/80 bg-white lg:col-span-7 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                <div>
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Tindakan Pengelola Sistem Terbaru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Riwayat perubahan konfigurasi akun, kelas, dan roster oleh Pengelola.</p>
                </div>
                <a href="{{ route('admin.audit.index', ['role' => 'system_admin']) }}"
                   class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                    Filter Pengelola
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Tindakan</th>
                            <th class="px-4 py-3">Pengelola</th>
                            <th class="px-4 py-3">Target</th>
                            <th class="px-4 py-3 text-right">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                        @forelse ($adminActivities as $log)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                                <td class="px-5 py-3">
                                    <span class="font-medium text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</span>
                                    <span class="block font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->action }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $log->actor?->name ?? 'Pengelola' }}</td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ $log->target_type ?? '-' }}@if ($log->target_id)#{{ $log->target_id }}@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $log->occurred_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada tindakan administratif Pengelola yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Batas Kewenangan & Tata Kelola Privasi --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 lg:col-span-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Batas Kewenangan &amp; Keamanan</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Prinsip pemisahan peran SAPA JIWA yang ditegakkan di server.</p>

            <ul class="mt-4 space-y-3 text-xs text-slate-700 dark:text-slate-300">
                <li class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="font-semibold text-slate-900 dark:text-white">Privasi Konseling Terpisah:</span>
                    Isi keluhan, percakapan chat, dan lampiran siswa hanya diakses siswa dan Guru BK yang ditugaskan.
                </li>
                <li class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="font-semibold text-slate-900 dark:text-white">Audit Log Permanen:</span>
                    Trigger PostgreSQL menolak perintah <code class="font-mono">UPDATE</code> dan <code class="font-mono">DELETE</code> pada tabel <code class="font-mono">audit_logs</code>.
                </li>
                <li class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                    <span class="font-semibold text-slate-900 dark:text-white">Penghapusan Data Siswa:</span>
                    Dilakukan berdasarkan konfirmasi Guru BK dengan pencatatan pseudonim pada Deletion Ledger tanpa menghapus roster induk.
                </li>
            </ul>

            <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-3 text-xs dark:border-[#27273A]">
                <a href="{{ route('admin.settings.index') }}" class="font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                    Lihat Konfigurasi Keamanan
                </a>
                <span class="text-slate-300 dark:text-slate-600">|</span>
                <a href="{{ route('admin.backup.index') }}" class="font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                    SOP Backup &amp; Restore
                </a>
            </div>
        </section>
    </div>
</div>
@endsection
