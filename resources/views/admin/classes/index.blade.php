@extends('layouts.app')

@section('title', 'Kelola Kelas — SAPA JIWA')
@section('topbar_title', 'Manajemen Data Kelas')

@section('content')
<div class="space-y-6">
    {{-- Header & Aksi Utama --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Kelola Kelas &amp; Tahun Ajaran</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar kelas aktif, tahun ajaran, dan keterhubungan dengan siswa serta kode aktivasi.</p>
        </div>
        <div>
            <a href="{{ route('admin.classes.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Kelas Baru</span>
            </a>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.classes.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="search" name="q" value="{{ $search ?? '' }}"
                       placeholder="Cari nama kelas atau tahun ajaran (contoh: 7A atau 2026/2027)..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-9 pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100 dark:focus:ring-purple-900/50">
            </div>

            <div class="flex items-center gap-2">
                <select name="status"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(($status ?? '') === 'active')>Hanya Aktif</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>Hanya Nonaktif</option>
                </select>

                <button type="submit"
                        class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                    Filter
                </button>

                @if(!empty($search) || !empty($status))
                    <a href="{{ route('admin.classes.index') }}"
                       class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-400 dark:hover:bg-[#252538]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Kelas (Desktop Table & Mobile Card View) --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        {{-- Tampilan Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Nama Kelas</th>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Total Siswa Terdaftar</th>
                        <th class="px-5 py-3.5">Kode Aktivasi</th>
                        <th class="px-5 py-3.5">Status Kelas</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($classes as $class)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-4 font-heading text-sm font-bold text-slate-900 dark:text-white">
                                {{ $class->class_name }}
                            </td>
                            <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                                {{ $class->academic_year }}
                            </td>
                            <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-medium text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                    </svg>
                                    {{ $class->rosters_count }} Siswa
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                                <span class="font-mono text-slate-700 dark:text-slate-300">
                                    {{ $class->activation_codes_count }} Kode
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($class->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/40">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.classes.edit', $class) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-purple-50/60 px-3 py-1.5 text-xs font-semibold text-[#7C3AED] transition hover:bg-[#7C3AED] hover:text-white dark:border-purple-800/40 dark:bg-purple-950/40 dark:text-purple-300">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Ubah</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="h-12 w-12 rounded-full bg-purple-50 dark:bg-purple-950/40 flex items-center justify-center text-[#7C3AED]">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                                        </svg>
                                    </div>
                                    <p class="mt-2 font-medium text-slate-600 dark:text-slate-300">Belum ada kelas yang sesuai dengan filter.</p>
                                    <a href="{{ route('admin.classes.create') }}" class="mt-2 text-xs font-semibold text-[#7C3AED] hover:underline">
                                        + Tambah kelas sekarang
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile (Card View) --}}
        <div class="md:hidden divide-y divide-slate-100 dark:divide-[#27273A]">
            @forelse ($classes as $class)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="font-heading text-base font-bold text-slate-900 dark:text-white">{{ $class->class_name }}</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Tahun Ajaran: {{ $class->academic_year }}</span>
                        </div>
                        @if ($class->is_active)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-400">
                                Nonaktif
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-400">
                        <span>Siswa: <strong class="text-slate-800 dark:text-slate-200">{{ $class->rosters_count }}</strong></span>
                        <span>Kode Aktivasi: <strong class="text-slate-800 dark:text-slate-200">{{ $class->activation_codes_count }}</strong></span>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <a href="{{ route('admin.classes.edit', $class) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-purple-50 px-3 py-1.5 text-xs font-semibold text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                            <span>Ubah Kelas</span> &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Belum ada kelas ditemukan.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Pagination --}}
    @if ($classes->hasPages())
        <div class="mt-4">
            {{ $classes->links() }}
        </div>
    @endif
</div>
@endsection