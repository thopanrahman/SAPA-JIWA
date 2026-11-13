@extends('layouts.app')

@section('title', 'Detail Siswa: ' . $roster->student_name . ' — SAPA JIWA')
@section('topbar_title', 'Detail Data Siswa')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rosters.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Roster</span>
        </a>
    </div>

    {{-- Kartu Utama Identitas Siswa --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300 font-heading font-extrabold text-xl shadow-xs">
                    {{ strtoupper(substr($roster->student_name, 0, 1)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                            {{ $roster->student_name }}
                        </h1>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match ($roster->student_status) {
                            'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
                            'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300',
                            default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-400',
                        } }}">
                            Status: {{ match ($roster->student_status) {
                                'active' => 'Aktif',
                                'graduated' => 'Lulus',
                                'inactive' => 'Nonaktif',
                                default => $roster->student_status,
                            } }}
                        </span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <span>NIS Resmi: <strong class="font-mono text-[#7C3AED] dark:text-purple-300">{{ $roster->nis }}</strong></span>
                        <span>&middot;</span>
                        <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            Read-Only (Terlindungi)
                        </span>
                    </div>
                </div>
            </div>

            <div>
                <a href="{{ route('admin.rosters.edit', $roster) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-4 py-2 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Koreksi Nama / Pindah Kelas</span>
                </a>
            </div>
        </div>

        {{-- Grid Detail Status & Kelas --}}
        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-6 sm:grid-cols-3 dark:border-[#27273A]">
            <div class="rounded-xl border border-purple-50 bg-[#EDE5FA]/30 p-4 dark:border-purple-900/30 dark:bg-purple-950/20">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelas Saat Ini</span>
                <p class="mt-1 font-heading text-lg font-bold text-slate-900 dark:text-white">
                    {{ $roster->schoolClass?->class_name ?? '—' }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Tahun Ajaran {{ $roster->schoolClass?->academic_year ?? '—' }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Akun Pengguna SAPA JIWA</span>
                @if ($roster->user)
                    <p class="mt-1 font-heading text-sm font-bold text-slate-900 dark:text-white truncate">
                        {{ $roster->user->name }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                        {{ $roster->user->email }} &middot;
                        <span class="{{ $roster->user->is_active ? 'text-emerald-600 font-semibold' : 'text-rose-500' }}">
                            {{ $roster->user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </p>
                @else
                    <p class="mt-1 text-sm font-semibold text-slate-500 dark:text-slate-400">Belum Terhubung Akun</p>
                    <p class="text-[11px] text-slate-400">Siswa dapat aktivasi akun menggunakan kode aktivasi kelas.</p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelulusan &amp; Retensi Data</span>
                @if ($roster->graduated_at)
                    <p class="mt-1 font-heading text-sm font-bold text-sky-600 dark:text-sky-400">
                        Lulus: {{ $roster->graduated_at->format('d/m/Y') }}
                    </p>
                    <p class="text-[11px] text-slate-400">Dalam masa retensi pascakelulusan sekolah.</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-700 dark:text-slate-300">Belum Berstatus Lulus</p>
                    <p class="text-[11px] text-slate-400">Masih menempuh pendidikan di sekolah.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Riwayat Perpindahan Kelas --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                    Riwayat Perpindahan Kelas (Mutasi)
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Rekam jejak perpindahan kelas yang tercatat secara permanen di database.
                </p>
            </div>
            <div class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 flex items-center gap-1.5">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span>Konseling &amp; Percakapan Aman</span>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                    <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Kelas Terkait</th>
                            <th class="px-5 py-3.5">Tahun Ajaran</th>
                            <th class="px-5 py-3.5">Mulai Terdaftar</th>
                            <th class="px-5 py-3.5">Selesai / Berakhir</th>
                            <th class="px-5 py-3.5">Sumber Mutasi</th>
                            <th class="px-5 py-3.5 text-right">Status Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                        @forelse ($roster->classHistories as $history)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                                <td class="px-5 py-3.5 font-heading text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $history->schoolClass?->class_name ?? 'Kelas #' . $history->class_id }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $history->schoolClass?->academic_year ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $history->started_at ? $history->started_at->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-500 dark:text-slate-400">
                                    {{ $history->ended_at ? $history->ended_at->format('d/m/Y H:i') : 'Saat Ini (Aktif)' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-mono text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ match($history->source) {
                                            'input-manual' => 'Input Manual',
                                            'impor' => 'Impor Berkas',
                                            'mutasi' => 'Mutasi Kelas',
                                            default => $history->source ?? 'Sistem'
                                        } }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if ($history->ended_at === null)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Kelas Aktif
                                        </span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                            Riwayat Lampau
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                    Belum ada rekam jejak riwayat kelas untuk siswa ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection