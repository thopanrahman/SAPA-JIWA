@extends('layouts.app')

@section('title', 'Manajemen Kelas | SAPA JIWA')
@section('topbar_title', 'Manajemen Kelas')

@section('content')
@php
    $hasFilters = $search !== '' || $status !== '' || $academicYear !== '';
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Manajemen Kelas</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pengelolaan kelas dan tahun ajaran ({{ $activeClasses }} aktif dari {{ $totalClasses }} kelas terdaftar). Kelas dinonaktifkan, bukan dihapus fisik.
            </p>
        </div>

        <a href="{{ route('admin.classes.create') }}"
           class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Kelas</span>
        </a>
    </div>

    {{-- Pencarian & Filter --}}
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.classes.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Cari Kelas
                </label>
                <input id="q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Nama kelas atau tahun ajaran (contoh: 7A, 2026/2027)..."
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            <div class="md:col-span-3">
                <label for="academic_year" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Tahun Ajaran
                </label>
                <select id="academic_year" name="academic_year"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Tahun Ajaran</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year }}" @selected($academicYear === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Status
                </label>
                <select id="status" name="status"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit"
                        class="min-h-[40px] flex-1 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                    Terapkan
                </button>
                @if ($hasFilters)
                    <a href="{{ route('admin.classes.index') }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Daftar Kelas --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-4 py-3.5">Tahun Ajaran</th>
                        <th class="px-4 py-3.5">Siswa di Roster</th>
                        <th class="px-4 py-3.5">Aktivasi Akun</th>
                        <th class="px-4 py-3.5">Riwayat Kode</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($classes as $class)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.classes.show', $class) }}"
                                   class="font-heading text-sm font-bold text-slate-900 hover:text-[#7138D3] hover:underline dark:text-white dark:hover:text-purple-300">
                                    {{ $class->class_name }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-slate-600 dark:text-slate-300">{{ $class->academic_year }}</td>
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-200">
                                <span class="font-semibold tabular-nums">{{ $class->rosters_count }}</span> siswa
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">({{ $class->active_rosters_count }} aktif)</span>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-200">
                                <span class="font-mono font-semibold tabular-nums">{{ $class->linked_rosters_count }}/{{ $class->rosters_count }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">terhubung</span>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-slate-600 dark:text-slate-300">
                                {{ $class->activation_codes_count }} kode
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($class->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300 dark:ring-slate-700">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right space-x-1.5">
                                <a href="{{ route('admin.classes.show', $class) }}"
                                   class="inline-flex min-h-[34px] items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-200">
                                    Detail
                                </a>
                                <a href="{{ route('admin.classes.edit', $class) }}"
                                   class="inline-flex min-h-[34px] items-center rounded-lg bg-[#EDE5FA] px-3 py-1 text-xs font-semibold text-[#5B21B6] hover:bg-purple-200/80 dark:bg-purple-950/60 dark:text-purple-200">
                                    Ubah
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">Belum ada kelas yang sesuai dengan filter.</p>
                                <a href="{{ route('admin.classes.create') }}" class="mt-2 inline-block text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                                    Tambah kelas baru
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card View --}}
        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($classes as $class)
                <div class="space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('admin.classes.show', $class) }}" class="font-heading text-base font-bold text-slate-900 dark:text-white">
                                {{ $class->class_name }}
                            </a>
                            <p class="font-mono text-xs text-slate-500 dark:text-slate-400">Tahun Ajaran {{ $class->academic_year }}</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $class->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300' }}">
                            {{ $class->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                        <span>Siswa: <strong>{{ $class->rosters_count }}</strong></span>
                        <span>Terhubung: <strong>{{ $class->linked_rosters_count }}</strong></span>
                        <span>Kode: <strong>{{ $class->activation_codes_count }}</strong></span>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <a href="{{ route('admin.classes.show', $class) }}"
                           class="inline-flex min-h-[38px] items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-[#2D2D3F] dark:text-slate-200">
                            Detail
                        </a>
                        <a href="{{ route('admin.classes.edit', $class) }}"
                           class="inline-flex min-h-[38px] items-center rounded-lg bg-[#EDE5FA] px-3 py-1.5 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                            Ubah
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada kelas ditemukan.</div>
            @endforelse
        </div>
    </div>

    @if ($classes->hasPages())
        <div>{{ $classes->links() }}</div>
    @endif
</div>
@endsection
