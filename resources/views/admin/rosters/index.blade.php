@extends('layouts.app')

@section('title', 'Roster Siswa | SAPA JIWA')
@section('topbar_title', 'Manajemen Roster Siswa')

@section('content')
@php
    $hasFilters = $search !== '' || $classId > 0 || $status !== '' || $account !== '';
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Roster Siswa Resmi</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Data induk siswa MTs Muhammadiyah 1 Samarinda sebagai dasar validasi NIS, aktivasi akun, dan pemantauan kesesuaian akses.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.rosters.import') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Impor CSV/XLSX</span>
            </a>

            <a href="{{ route('admin.rosters.create') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Siswa</span>
            </a>
        </div>
    </div>

    {{-- Tab Ringkas Kesesuaian Roster & Akun --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.rosters.index') }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $account === '' && ! $hasFilters ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Semua Roster</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $summary['total'] }}</span>
        </a>
        <a href="{{ route('admin.rosters.index', ['account' => 'linked']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $account === 'linked' ? 'border-emerald-500 bg-emerald-50 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-200' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Terhubung Akun</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $summary['linked'] }}</span>
        </a>
        <a href="{{ route('admin.rosters.index', ['account' => 'unlinked']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $account === 'unlinked' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Belum Ada Akun</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $summary['unlinked'] }}</span>
        </a>
        <a href="{{ route('admin.rosters.index', ['account' => 'mismatch']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $account === 'mismatch' ? 'border-amber-500 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200' : 'border-slate-200 bg-white text-slate-600 hover:border-amber-400 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Perlu Perhatian (Tidak Sinkron)</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $summary['mismatch'] }}</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.rosters.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-4">
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Cari NIS / Nama Siswa
                </label>
                <input id="q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Masukkan NIS atau nama resmi..."
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            <div class="md:col-span-2">
                <label for="class_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Kelas
                </label>
                <select id="class_id" name="class_id"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="0">Semua Kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->class_id }}" @selected($classId === $class->class_id)>
                            {{ $class->class_name }} ({{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Status Siswa
                </label>
                <select id="status" name="status"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    <option value="graduated" @selected($status === 'graduated')>Lulus</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="account" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Kesesuaian Akun
                </label>
                <select id="account" name="account"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua</option>
                    <option value="linked" @selected($account === 'linked')>Terhubung Akun</option>
                    <option value="unlinked" @selected($account === 'unlinked')>Belum Ada Akun</option>
                    <option value="mismatch" @selected($account === 'mismatch')>Tidak Sinkron / Belum Verifikasi</option>
                </select>
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit"
                        class="min-h-[40px] flex-1 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                    Terapkan
                </button>
                @if ($hasFilters)
                    <a href="{{ route('admin.rosters.index') }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Roster --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-[#27273A] dark:text-slate-400">
            Menampilkan <strong class="text-slate-900 dark:text-white">{{ $rosters->total() }}</strong> data siswa
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">NIS</th>
                        <th class="px-4 py-3.5">Nama Resmi Siswa</th>
                        <th class="px-4 py-3.5">Kelas &amp; Tahun Ajaran</th>
                        <th class="px-4 py-3.5">Status Roster</th>
                        <th class="px-4 py-3.5">Kesesuaian Akun SAPA JIWA</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($rosters as $roster)
                        @php
                            $linkedUser = $roster->user;
                            $statusMismatch = $linkedUser && (
                                ($roster->student_status === 'active' && ! $linkedUser->is_active) ||
                                ($roster->student_status !== 'active' && $linkedUser->is_active)
                            );
                            $unverifiedUser = $linkedUser && $linkedUser->email_verified_at === null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">
                                {{ $roster->nis }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900 dark:text-white">
                                <a href="{{ route('admin.rosters.show', $roster) }}" class="hover:text-[#7138D3] hover:underline dark:hover:text-purple-300">
                                    {{ $roster->student_name }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                @if ($roster->schoolClass)
                                    <a href="{{ route('admin.classes.show', $roster->schoolClass) }}" class="font-semibold hover:text-[#7138D3] hover:underline dark:hover:text-purple-300">
                                        {{ $roster->schoolClass->class_name }}
                                    </a>
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">({{ $roster->schoolClass->academic_year }})</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ match ($roster->student_status) {
                                    'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/60 dark:text-sky-300',
                                    default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300',
                                } }}">
                                    {{ match ($roster->student_status) { 'active' => 'Aktif', 'graduated' => 'Lulus', default => 'Nonaktif' } }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($linkedUser)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($statusMismatch)
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300">
                                                Status Tidak Sinkron
                                            </span>
                                        @elseif ($unverifiedUser)
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300">
                                                Belum Verifikasi Email
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                Sesuai ({{ $linkedUser->is_active ? 'Aktif' : 'Nonaktif' }})
                                            </span>
                                        @endif
                                        <a href="{{ route('admin.users.show', $linkedUser) }}"
                                           class="font-mono text-[11px] text-[#7138D3] hover:underline dark:text-purple-300">
                                            #{{ $linkedUser->user_id }}
                                        </a>
                                    </div>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                                        Belum Aktivasi
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right space-x-1.5">
                                <a href="{{ route('admin.rosters.show', $roster) }}"
                                   class="inline-flex min-h-[34px] items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-200">
                                    Detail
                                </a>
                                <a href="{{ route('admin.rosters.edit', $roster) }}"
                                   class="inline-flex min-h-[34px] items-center rounded-lg bg-[#EDE5FA] px-2.5 py-1 text-xs font-semibold text-[#5B21B6] hover:bg-purple-200/80 dark:bg-purple-950/60 dark:text-purple-200">
                                    Koreksi / Pindah
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">Tidak ada data siswa yang cocok dengan filter.</p>
                                <div class="mt-2 flex items-center justify-center gap-3 text-xs">
                                    <a href="{{ route('admin.rosters.create') }}" class="font-semibold text-[#7138D3] hover:underline dark:text-purple-300">Tambah manual</a>
                                    <span class="text-slate-300">|</span>
                                    <a href="{{ route('admin.rosters.import') }}" class="font-semibold text-[#7138D3] hover:underline dark:text-purple-300">Impor berkas</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card View --}}
        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($rosters as $roster)
                <div class="space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-semibold text-[#7138D3] dark:text-purple-300">{{ $roster->nis }}</span>
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $roster->student_name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Kelas {{ $roster->schoolClass?->class_name ?? '-' }} ({{ $roster->schoolClass?->academic_year ?? '-' }})
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $roster->student_status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300' }}">
                            {{ match ($roster->student_status) { 'active' => 'Aktif', 'graduated' => 'Lulus', default => 'Nonaktif' } }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400">
                            Akun:
                            @if ($roster->user)
                                <strong class="text-emerald-700 dark:text-emerald-300">Terhubung ({{ $roster->user->is_active ? 'Aktif' : 'Nonaktif' }})</strong>
                            @else
                                <span>Belum Aktivasi</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <a href="{{ route('admin.rosters.show', $roster) }}"
                           class="inline-flex min-h-[38px] items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-[#2D2D3F] dark:text-slate-200">
                            Detail
                        </a>
                        <a href="{{ route('admin.rosters.edit', $roster) }}"
                           class="inline-flex min-h-[38px] items-center rounded-lg bg-[#EDE5FA] px-3 py-1.5 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                            Koreksi / Pindah
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Tidak ada siswa ditemukan.</div>
            @endforelse
        </div>
    </div>

    @if ($rosters->hasPages())
        <div>{{ $rosters->links() }}</div>
    @endif
</div>
@endsection
