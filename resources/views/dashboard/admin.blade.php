@extends('layouts.app')

@section('title', 'Dashboard Pengelola Sistem — SAPA JIWA')
@section('topbar_title', 'Dashboard Pengelola Sistem')

@section('content')
<div class="space-y-8">
    {{-- Header Sambutan --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Dashboard Pengelola Sistem</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola dan pantau operasional SAPA JIWA MTs Muhammadiyah 1 Samarinda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.classes.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-semibold text-[#7C3AED] shadow-xs transition hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-[#27273A]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                </svg>
                <span>Kelola Kelas</span>
            </a>
            <a href="{{ route('admin.rosters.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-4 py-2 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Siswa</span>
            </a>
        </div>
    </div>

    {{-- 4 Stat Cards Sesuai Mockup 10.png --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Card 1: Total Akun --}}
        <div class="relative overflow-hidden rounded-2xl border border-purple-100 bg-white p-5 shadow-xs transition hover:shadow-md dark:border-purple-900/30 dark:bg-[#1C1C2A]">
            <div class="flex items-start justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                    <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </div>
                <span class="rounded-full bg-purple-50 px-2.5 py-1 text-[11px] font-semibold text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                    Data Aktual
                </span>
            </div>
            <div class="mt-4">
                <p class="font-heading text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $totalUsers }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">Total Akun Pengguna</p>
            </div>
        </div>

        {{-- Card 2: Total Siswa --}}
        <div class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-[#DDF3D2]/25 p-5 shadow-xs transition hover:shadow-md dark:border-emerald-800/30 dark:bg-emerald-950/20">
            <div class="flex items-start justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                    </svg>
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {{ $activeRosters }} Aktif
                </span>
            </div>
            <div class="mt-4">
                <p class="font-heading text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $totalRosters }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">Total Siswa Terdaftar</p>
            </div>
        </div>

        {{-- Card 3: Total Guru BK --}}
        <div class="relative overflow-hidden rounded-2xl border border-purple-100 bg-[#EDE5FA]/30 p-5 shadow-xs transition hover:shadow-md dark:border-purple-900/30 dark:bg-purple-950/20">
            <div class="flex items-start justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-900/50 dark:text-purple-300">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <span class="rounded-full bg-purple-100/70 px-2.5 py-1 text-[11px] font-semibold text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                    Konselor BK
                </span>
            </div>
            <div class="mt-4">
                <p class="font-heading text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $usersByRole['counselor'] ?? 0 }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">Total Guru BK Aktif</p>
            </div>
        </div>

        {{-- Card 4: Sistem Berjalan --}}
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:shadow-md dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex items-start justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $databaseConnected ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                    <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <span class="flex items-center gap-1.5 text-xs font-semibold {{ $databaseConnected ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    <span class="h-2 w-2 rounded-full {{ $databaseConnected ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                    {{ $databaseConnected ? 'Database Terhubung' : 'Database Gagal' }}
                </span>
            </div>
            <div class="mt-3 space-y-1 text-xs">
                <div class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <svg class="h-4 w-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Database: {{ $databaseConnected ? 'Terhubung (PostgreSQL)' : 'Gagal Konek' }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <svg class="h-4 w-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Status ini hanya memeriksa koneksi database, bukan seluruh layanan.</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bagian Tengah (Mockup 10.png): Aktivitas Sistem Terbaru & Manajemen Akun --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Aktivitas Sistem Terbaru (7 cols) --}}
        <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-7 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-[#27273A]">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-purple-50 p-2 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Aktivitas Sistem Terbaru</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Catatan aktivitas terkini dari audit log sistem.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.audit.index') }}"
                       class="inline-flex items-center gap-1 rounded-xl bg-purple-50 px-3 py-1.5 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-100 dark:bg-purple-950/50 dark:text-purple-300 dark:hover:bg-purple-900/50">
                        <span>Lihat Semua</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                {{-- Tabel Aktivitas Terbaru --}}
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-[#27273A]">
                                <th class="pb-3">Jenis Aktivitas</th>
                                <th class="pb-3">Pengguna</th>
                                <th class="pb-3">Waktu</th>
                                <th class="pb-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                            @forelse ($recentActivities as $log)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538]">
                                    <td class="py-3 font-medium text-slate-800 dark:text-slate-200 flex items-center gap-2">
                                        <div class="h-2 w-2 rounded-full bg-[#7C3AED]"></div>
                                        <span>{{ $log->action }}</span>
                                    </td>
                                    <td class="py-3 text-slate-600 dark:text-slate-400">
                                        {{ $log->actor?->name ?? 'Sistem' }}
                                    </td>
                                    <td class="py-3 text-slate-500 dark:text-slate-400">
                                        {{ $log->occurred_at ? $log->occurred_at->format('d/m H:i') : '-' }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/40">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Tercatat
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada aktivitas tercatat di audit log.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#27273A] flex items-center justify-between text-xs text-slate-400">
                <span>Audit log bersifat append-only.</span>
                <a href="{{ route('admin.audit.ledger') }}" class="font-medium text-[#7C3AED] hover:underline dark:text-purple-300">
                    Lihat Deletion Ledger &rarr;
                </a>
            </div>
        </div>

        {{-- Kolom Kanan: Manajemen Akun (5 cols) --}}
        <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-[#27273A]">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-purple-50 p-2 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Manajemen Akun</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan hak akses pengguna menurut peran.</p>
                        </div>
                    </div>
                </div>

                {{-- 3 Kartu Cepat Peran Sesuai Mockup 10.png --}}
                <div class="mt-4 grid grid-cols-3 gap-3">
                    {{-- Siswa --}}
                    <div class="flex flex-col items-center justify-between rounded-2xl border border-purple-50 bg-[#EDE5FA]/30 p-3 text-center dark:border-purple-900/30 dark:bg-purple-950/20">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#7C3AED] text-white font-bold text-xs shadow-xs">
                            S
                        </div>
                        <div class="my-2">
                            <p class="text-xs font-semibold text-slate-800 dark:text-white">Siswa</p>
                            <p class="font-heading text-lg font-bold text-[#7C3AED] dark:text-purple-300">
                                {{ $usersByRole['student'] ?? 0 }}
                            </p>
                            <p class="text-[10px] text-slate-400">Total Akun</p>
                        </div>
                        <a href="{{ route('admin.rosters.index') }}"
                           class="w-full rounded-xl bg-[#7C3AED] py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#6D28D9]">
                            Kelola Siswa &rarr;
                        </a>
                    </div>

                    {{-- Guru BK --}}
                    <div class="flex flex-col items-center justify-between rounded-2xl border border-emerald-50 bg-[#DDF3D2]/30 p-3 text-center dark:border-emerald-900/30 dark:bg-emerald-950/20">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white font-bold text-xs shadow-xs">
                            BK
                        </div>
                        <div class="my-2">
                            <p class="text-xs font-semibold text-slate-800 dark:text-white">Guru BK</p>
                            <p class="font-heading text-lg font-bold text-emerald-700 dark:text-emerald-300">
                                {{ $usersByRole['counselor'] ?? 0 }}
                            </p>
                            <p class="text-[10px] text-slate-400">Total Akun</p>
                        </div>
                        <a href="{{ route('admin.users.index') }}"
                           class="w-full rounded-xl bg-emerald-600 py-1.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700">
                            Kelola BK &rarr;
                        </a>
                    </div>

                    {{-- Pengelola --}}
                    <div class="flex flex-col items-center justify-between rounded-2xl border border-purple-100 bg-white p-3 text-center dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#11111B] text-white font-bold text-xs shadow-xs dark:bg-slate-700">
                            P
                        </div>
                        <div class="my-2">
                            <p class="text-xs font-semibold text-slate-800 dark:text-white">Pengelola</p>
                            <p class="font-heading text-lg font-bold text-slate-800 dark:text-slate-100">
                                {{ $usersByRole['system_admin'] ?? 0 }}
                            </p>
                            <p class="text-[10px] text-slate-400">Administrator</p>
                        </div>
                        <a href="{{ route('admin.users.index') }}"
                           class="w-full rounded-xl bg-slate-800 py-1.5 text-[11px] font-semibold text-white transition hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600">
                            Kelola &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#27273A] flex items-center justify-between">
                <a href="{{ route('admin.users.create') }}"
                   class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-purple-300 py-2 text-xs font-semibold text-[#7C3AED] hover:bg-purple-50 dark:border-purple-800 dark:text-purple-300 dark:hover:bg-purple-950/40">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    <span>Buat Akun Guru BK Baru</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Bagian Bawah (Mockup 10.png): Status Keamanan Operasional & Log Aktivitas Administratif --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Integritas Keamanan & Data Sekolah (6 cols) --}}
        <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 border-b border-slate-100 pb-4 dark:border-[#27273A]">
                    <div class="rounded-lg bg-emerald-50 p-2 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Integritas &amp; Keamanan Data</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Proteksi data konseling siswa MTs Muhammadiyah 1 Samarinda.</p>
                    </div>
                </div>

                <div class="mt-4 space-y-3 text-xs">
                    <div class="flex items-start gap-2.5 rounded-xl bg-purple-50/50 p-3 text-slate-700 dark:bg-purple-950/20 dark:text-slate-300">
                        <svg class="h-4 w-4 text-[#7C3AED] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">Privasi Konseling Terjaga:</span>
                            Data keluhan dan percakapan siswa bersifat privat antara siswa dan Guru BK, tidak dapat dibaca Pengelola.
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 rounded-xl bg-slate-50 p-3 text-slate-700 dark:bg-[#252538] dark:text-slate-300">
                        <svg class="h-4 w-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">Audit Log Tanpa Modifikasi:</span>
                            Seluruh aksi krusial tercatat secara append-only dan tidak dapat diubah maupun dihapus.
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 rounded-xl bg-slate-50 p-3 text-slate-700 dark:bg-[#252538] dark:text-slate-300">
                        <svg class="h-4 w-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">Tahun Ajaran &amp; Kelas:</span>
                            Terdapat {{ $totalClasses }} kelas terdata ({{ $activeClassesCount }} kelas aktif).
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#27273A] flex items-center justify-between text-xs">
                <a href="{{ route('admin.classes.index') }}" class="font-medium text-[#7C3AED] hover:underline dark:text-purple-300">
                    Buka Manajemen Kelas &rarr;
                </a>
                <a href="{{ route('admin.rosters.import') }}" class="font-medium text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                    Impor Roster CSV/XLSX
                </a>
            </div>
        </div>

        {{-- Kolom Kanan: Log Aktivitas Administratif (6 cols) --}}
        <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-[#27273A]">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-purple-50 p-2 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Log Aktivitas Administratif</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Aksi akun pengelola sistem tercatat otomatis.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.audit.index') }}"
                       class="inline-flex items-center gap-1 rounded-xl bg-purple-50 px-3 py-1.5 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-100 dark:bg-purple-950/50 dark:text-purple-300 dark:hover:bg-purple-900/50">
                        <span>Lihat Semua</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                {{-- Tabel Ringkas Aktivitas Admin --}}
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-[#27273A]">
                                <th class="pb-3">Aktivitas</th>
                                <th class="pb-3">Aktor</th>
                                <th class="pb-3 text-right">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                            @forelse ($adminActivities as $log)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538]">
                                    <td class="py-3 font-medium text-slate-800 dark:text-slate-200">
                                        <span class="rounded-md bg-purple-50 px-1.5 py-0.5 font-mono text-[11px] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-slate-600 dark:text-slate-400">
                                        {{ $log->actor?->name ?? 'Pengelola' }}
                                    </td>
                                    <td class="py-3 text-right text-slate-500 dark:text-slate-400">
                                        {{ $log->occurred_at ? $log->occurred_at->format('d/m/Y H:i') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-slate-400">Belum ada aktivitas administratif baru.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#27273A] text-right">
                <a href="{{ route('admin.audit.index') }}" class="text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
                    Buka Log Audit Lengkap &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection