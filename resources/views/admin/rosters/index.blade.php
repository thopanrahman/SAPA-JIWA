@extends('layouts.app')

@section('title', 'Roster Siswa — SAPA JIWA')
@section('topbar_title', 'Manajemen Roster Siswa')

@section('content')
<div class="space-y-6">
    {{-- Header & Aksi --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Roster Siswa Resmi</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Data induk resmi siswa MTs Muhammadiyah 1 Samarinda dan status keterhubungan akun.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.rosters.import') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-semibold text-[#7C3AED] shadow-xs transition hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-[#252538]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Impor Berkas (CSV/XLSX)</span>
            </a>
            <a href="{{ route('admin.rosters.create') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Siswa Manual</span>
            </a>
        </div>
    </div>

    {{-- Filter Pencarian & Kelas/Status --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.rosters.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="search" name="q" value="{{ $search }}"
                       placeholder="Cari berdasarkan NIS atau Nama resmi siswa..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-9 pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100 dark:focus:ring-purple-900/50">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="class_id"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
                    <option value="0">Semua Kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->class_id }}" @selected($classId === $class->class_id)>
                            {{ $class->class_name }} ({{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>

                <select name="status"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    <option value="graduated" @selected($status === 'graduated')>Lulus</option>
                </select>

                <button type="submit"
                        class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                    Terapkan
                </button>

                @if ($search !== '' || $classId > 0 || $status !== '')
                    <a href="{{ route('admin.rosters.index') }}"
                       class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-400 dark:hover:bg-[#252538]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Roster Siswa (Desktop & Mobile) --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        {{-- Tampilan Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">NIS</th>
                        <th class="px-5 py-3.5">Nama Resmi Siswa</th>
                        <th class="px-5 py-3.5">Kelas &amp; Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Status Siswa</th>
                        <th class="px-5 py-3.5">Akun SAPA JIWA</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($rosters as $roster)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-4 font-mono font-semibold text-[#7C3AED] dark:text-purple-300">
                                {{ $roster->nis }}
                            </td>
                            <td class="px-5 py-4 font-medium text-slate-900 dark:text-white">
                                <a href="{{ route('admin.rosters.show', $roster) }}" class="hover:text-[#7C3AED] hover:underline">
                                    {{ $roster->student_name }}
                                </a>
                            </td>
                            <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                                <span class="font-semibold text-slate-800 dark:text-slate-100">
                                    {{ $roster->schoolClass?->class_name ?? '—' }}
                                </span>
                                <span class="text-xs text-slate-400">
                                    ({{ $roster->schoolClass?->academic_year ?? '—' }})
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ match ($roster->student_status) {
                                    'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/40',
                                    'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300',
                                    default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-400',
                                } }}">
                                    {{ match ($roster->student_status) {
                                        'active' => 'Aktif',
                                        'graduated' => 'Lulus',
                                        'inactive' => 'Nonaktif',
                                        default => $roster->student_status,
                                    } }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($roster->user_id)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Terhubung
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                        Belum Ada Akun
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-2">
                                <a href="{{ route('admin.rosters.show', $roster) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#7C3AED] hover:bg-purple-50 dark:border-purple-800/40 dark:bg-[#1C1C2A] dark:text-purple-300">
                                    Detail
                                </a>
                                <a href="{{ route('admin.rosters.edit', $roster) }}"
                                   class="inline-flex items-center gap-1 rounded-lg bg-[#7C3AED] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#6D28D9]">
                                    Pindah / Koreksi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="h-12 w-12 rounded-full bg-purple-50 dark:bg-purple-950/40 flex items-center justify-center text-[#7C3AED]">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                                        </svg>
                                    </div>
                                    <p class="mt-2 font-medium text-slate-600 dark:text-slate-300">Tidak ada data siswa yang cocok dengan kriteria.</p>
                                    <div class="mt-2 flex gap-3">
                                        <a href="{{ route('admin.rosters.create') }}" class="text-xs font-semibold text-[#7C3AED] hover:underline">
                                            + Tambah manual
                                        </a>
                                        <span class="text-slate-300">|</span>
                                        <a href="{{ route('admin.rosters.import') }}" class="text-xs font-semibold text-[#7C3AED] hover:underline">
                                            Impor berkas
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile (Card View) --}}
        <div class="md:hidden divide-y divide-slate-100 dark:divide-[#27273A]">
            @forelse ($rosters as $roster)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="font-mono text-xs font-bold text-[#7C3AED] dark:text-purple-300">{{ $roster->nis }}</span>
                            <h3 class="font-semibold text-slate-900 dark:text-white">{{ $roster->student_name }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Kelas: {{ $roster->schoolClass?->class_name ?? '—' }} ({{ $roster->schoolClass?->academic_year ?? '—' }})
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $roster->student_status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ match ($roster->student_status) { 'active' => 'Aktif', 'graduated' => 'Lulus', default => 'Nonaktif' } }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">Status Akun:</span>
                        @if ($roster->user_id)
                            <span class="font-semibold text-emerald-600">Akun Terhubung</span>
                        @else
                            <span class="text-slate-400">Belum Ada Akun</span>
                        @endif
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <a href="{{ route('admin.rosters.show', $roster) }}"
                           class="rounded-lg border border-purple-200 px-3 py-1.5 text-xs font-medium text-[#7C3AED]">
                            Detail
                        </a>
                        <a href="{{ route('admin.rosters.edit', $roster) }}"
                           class="rounded-lg bg-[#7C3AED] px-3 py-1.5 text-xs font-semibold text-white">
                            Pindah / Koreksi
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Tidak ada siswa ditemukan.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Pagination --}}
    @if ($rosters->hasPages())
        <div class="mt-4">
            {{ $rosters->links() }}
        </div>
    @endif
</div>
@endsection