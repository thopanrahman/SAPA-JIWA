@extends('layouts.bk-dashboard')

@section('title', 'Daftar Siswa — SAPA JIWA')
@section('header_title', 'Daftar Siswa')
@section('header_subtitle', 'Data roster resmi sekolah yang terhubung secara real-time.')

@section('content')
    @php
        $initialStudentStats = [
            'totalStudents' => (int) ($totalStudents ?? 0),
            'activeStudents' => (int) ($activeStudents ?? 0),
            'activatedAccounts' => (int) ($activatedAccounts ?? 0),
        ];
    @endphp
    <div class="space-y-5"
         x-data="counselorStudentStats"
         data-initial-stats="{{ json_encode($initialStudentStats) }}">

        {{-- Ringkasan statistik siswa realtime --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#F1EBFC] p-5 shadow-xs dark:border-purple-900/50 dark:bg-purple-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 p-2 shadow-sm dark:bg-white/10">
                        <img src="{{ asset('assets/pages/dashboard/guru bk/fiks/siswa_terdafatar.png') }}" alt="Total Siswa" class="h-full w-full object-contain">
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.totalStudents">{{ $totalStudents ?? 0 }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Total Roster Sekolah</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-emerald-100 bg-[#E7F6DF] p-5 shadow-xs dark:border-emerald-900/50 dark:bg-emerald-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-emerald-700 shadow-sm dark:bg-white/10 dark:text-emerald-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.activeStudents">{{ $activeStudents ?? 0 }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Siswa Berstatus Aktif</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#EFE8FC] p-5 shadow-xs dark:border-purple-900/50 dark:bg-purple-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-[#7C3AED] shadow-sm dark:bg-white/10 dark:text-purple-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.activatedAccounts">{{ $activatedAccounts ?? 0 }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Akun Sudah Terhubung</p>
                    </div>
                </div>
            </article>
        </section>

        {{-- Pencarian & filter kelas --}}
        <section class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <form method="GET" action="{{ route('counselor.students.index') }}" class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[220px] flex-1">
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari NIS atau nama siswa..."
                           class="w-full rounded-xl border border-slate-200 bg-[#F7F4FC] py-2.5 pr-3 pl-10 text-xs text-slate-700 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </div>

                @if (isset($classes) && $classes->isNotEmpty())
                    <select name="class_id"
                            class="rounded-xl border border-slate-200 bg-[#F7F4FC] px-3.5 py-2.5 text-xs font-medium text-slate-700 focus:border-[#7C3AED] focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                        <option value="0">Semua Kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->class_id }}" @selected(($classId ?? 0) === $class->class_id)>
                                {{ $class->class_name }} ({{ $class->academic_year }})
                            </option>
                        @endforeach
                    </select>
                @endif

                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                    Cari
                </button>

                @if ($search !== '' || !empty($classId))
                    <a href="{{ route('counselor.students.index') }}"
                       class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                @endif
            </form>
        </section>

        {{-- Tabel daftar siswa --}}
        <section class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="mb-4 flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Daftar Roster Siswa</h2>
                <span class="rounded-full bg-[#EDE5FA] px-3 py-1 text-[11px] font-bold text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                    {{ $rosters->total() }} siswa
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-4 py-3">NIS</th>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Akun</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($rosters as $roster)
                            <tr class="transition-colors hover:bg-[#F7F4FC]/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-300">{{ $roster->nis }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                            <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                                                 alt="Foto profil {{ $roster->student_name }}"
                                                 class="h-full w-full object-cover object-top">
                                        </div>
                                        <span class="font-bold text-slate-900 dark:text-white">{{ $roster->student_name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $roster->schoolClass?->class_name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($roster->user_id)
                                        <span class="inline-flex items-center rounded-full bg-purple-50 px-2.5 py-1 text-[10px] font-bold text-[#7C3AED] ring-1 ring-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:ring-purple-900">
                                            Terhubung
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                                            Belum aktivasi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold {{ $roster->student_status === 'active'
                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-900'
                                        : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#11111B] dark:text-slate-300 dark:ring-slate-700' }}">
                                        {{ $roster->student_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('counselor.students.show', $roster) }}"
                                       class="inline-flex items-center rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-[11px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#11111B] dark:text-purple-300 dark:hover:bg-purple-950/40">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Tidak ada siswa yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($rosters->hasPages())
            <div>{{ $rosters->links() }}</div>
        @endif
    </div>
@endsection
