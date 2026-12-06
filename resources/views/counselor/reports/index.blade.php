@extends('layouts.bk-dashboard')

@section('title', 'Aktivitas — SAPA JIWA')
@section('header_title', 'Aktivitas')
@section('header_subtitle', 'Ringkasan aktivitas pendampingan, sebaran keluhan, dan laporan individu.')

@section('content')
    @php
        $totalCategory = max(1, $summary['by_category']->sum());
        $totalFeeling = max(1, $summary['by_feeling']->sum());
        $totalClass = max(1, $summary['by_class']->sum());
        $classCount = $summary['by_class']->count();

        $activeFilterCount = collect([
            $filters['from'],
            $filters['to'],
            $filters['class_id'],
            $filters['category'],
        ])->filter()->count();

        $feelingBg = [
            'senang' => 'bg-[#fff8dc] dark:bg-amber-950/40',
            'sedih' => 'bg-[#e9f1ff] dark:bg-blue-950/40',
            'marah' => 'bg-[#ffeaea] dark:bg-rose-950/40',
            'cemas' => 'bg-[#f2e8ff] dark:bg-purple-950/40',
            'kecewa' => 'bg-[#fff0e2] dark:bg-orange-950/40',
            'bingung' => 'bg-[#e6f7f2] dark:bg-emerald-950/40',
            'lelah' => 'bg-[#eef0ff] dark:bg-indigo-950/40',
        ];

        $initialReportStats = [
            'total' => $summary['total'],
            'urgent' => $summary['urgent'],
            'classCount' => $classCount,
            'by_category' => $summary['by_category']->all(),
            'by_feeling' => $summary['by_feeling']->all(),
        ];
    @endphp

    <div class="space-y-5"
         x-data="counselorReportStats"
         data-initial-stats="{{ json_encode($initialReportStats) }}">

        {{-- Ringkasan aktivitas --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#F1EBFC] p-5 shadow-xs dark:border-purple-900/50 dark:bg-purple-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-[#7C3AED] shadow-sm dark:bg-white/10 dark:text-purple-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.total">{{ $summary['total'] }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Total keluhan (filter)</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-rose-100 bg-[#FDE8EC] p-5 shadow-xs dark:border-rose-900/50 dark:bg-rose-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-rose-600 shadow-sm dark:bg-white/10 dark:text-rose-300">
                        <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-rose-600 font-heading dark:text-rose-400" x-text="stats.urgent">{{ $summary['urgent'] }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Keluhan prioritas</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-emerald-100 bg-[#E7F6DF] p-5 shadow-xs dark:border-emerald-900/50 dark:bg-emerald-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-emerald-700 shadow-sm dark:bg-white/10 dark:text-emerald-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.classCount">{{ $classCount }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Kelas dengan keluhan</p>
                    </div>
                </div>
            </article>
        </section>

        {{-- Filter & ekspor --}}
        <section class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Filter Aktivitas</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $activeFilterCount > 0 ? $activeFilterCount.' filter aktif' : 'Menampilkan seluruh periode' }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('counselor.reports.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-2 text-[11px] font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Ekspor CSV
                    </a>
                    <a href="{{ route('counselor.reports.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-[11px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-transparent dark:text-purple-300 dark:hover:bg-purple-950/40">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Ekspor XLSX
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('counselor.reports.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Dari
                    <input type="date" name="from" value="{{ $filters['from']?->toDateString() }}"
                           class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>
                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Sampai
                    <input type="date" name="to" value="{{ $filters['to']?->toDateString() }}"
                           class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>
                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Kelas
                    <select name="class_id"
                            class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                        <option value="0">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->class_id }}" @selected($filters['class_id'] === $class->class_id)>
                                {{ $class->class_name }} ({{ $class->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Kategori
                    <select name="category"
                            class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $key => $category)
                            <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $category['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#7C3AED] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#6D28D9]">
                        Terapkan
                    </button>
                    <a href="{{ route('counselor.reports.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- Sebaran kategori & perasaan (REALTIME + LOGO PERASAAN SISWA) --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Sebaran Kategori</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Kategori keluhan pada periode terpilih.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Live
                    </span>
                </div>

                <div class="mt-5 space-y-3.5">
                    @foreach ($summary['by_category'] as $key => $total)
                        @php
                            $meta = $categories[$key] ?? ['label' => ucfirst($key), 'color' => '#7C3AED'];
                            $catClass = array_key_exists($key, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $key : 'sapa-cat-default';
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                                <span class="font-semibold">{{ $meta['label'] }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100" x-text="categoryCount('{{ $key }}')">{{ $total }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                                <div class="h-2 rounded-full transition-all duration-300 {{ $catClass }} sapa-cat-bar"
                                     :style="categoryBarStyle('{{ $key }}')"
                                     data-progress-width="{{ round($total / $totalCategory * 100) }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75s.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Perasaan Siswa</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Perasaan yang paling sering diceritakan.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Live
                    </span>
                </div>

                <div class="mt-5 grid gap-2.5 sm:grid-cols-2">
                    @foreach ($summary['by_feeling'] as $key => $total)
                        @php
                            $meta = $feelings[$key] ?? ['label' => ucfirst($key), 'emoji' => '•'];
                            $bg = $feelingBg[$key] ?? 'bg-purple-50 dark:bg-purple-950/40';
                        @endphp
                        <div class="flex items-center gap-3 rounded-2xl border border-purple-100 px-3 py-2 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $bg }}">
                                <img src="{{ asset('assets/emotions/emotion-'.$key.'.png') }}"
                                     alt="Logo perasaan {{ $meta['label'] }}"
                                     class="h-7 w-7 object-contain"
                                     loading="lazy">
                            </span>
                            <span class="w-16 shrink-0 font-semibold text-slate-700 dark:text-slate-200">{{ $meta['label'] }}</span>
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                                <div class="h-2 rounded-full bg-[#A855F7] transition-all duration-300"
                                     :style="feelingBarStyle('{{ $key }}')"
                                     data-progress-width="{{ round($total / $totalFeeling * 100) }}"></div>
                            </div>
                            <span class="w-6 text-right font-bold text-slate-800 dark:text-slate-100" x-text="feelingCount('{{ $key }}')">{{ $total }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Per kelas & laporan individu --}}
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 xl:col-span-7 dark:border-slate-800 dark:bg-[#1C1C2A]">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Aktivitas per Kelas</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Jumlah keluhan berdasarkan kelas siswa.</p>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-xs">
                        <thead>
                            <tr class="bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                                <th class="rounded-l-xl px-3 py-2.5">Kelas</th>
                                <th class="px-3 py-2.5">Jumlah</th>
                                <th class="rounded-r-xl px-3 py-2.5">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse ($summary['by_class'] as $label => $total)
                                <tr>
                                    <td class="px-3 py-3 font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</td>
                                    <td class="px-3 py-3 font-bold text-slate-900 dark:text-white">{{ $total }}</td>
                                    <td class="px-3 py-3">
                                        <div class="h-2 w-full max-w-[180px] overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                                            <div class="h-2 rounded-full bg-[#7C3AED]" data-progress-width="{{ round($total / $totalClass * 100) }}"></div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-3 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data kelas pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 xl:col-span-5 dark:border-slate-800 dark:bg-[#1C1C2A]"
                 x-data="searchableList">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Laporan Individu</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih siswa untuk melihat riwayat keluhannya.</p>
                        </div>
                    </div>
                </div>

                <label class="relative mt-4 block">
                    <span class="sr-only">Cari siswa</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="search"
                           x-model.debounce.200ms="q"
                           placeholder="Cari nama siswa..."
                           class="w-full rounded-xl border border-slate-200 bg-[#F7F4FC] py-2 pr-3 pl-9 text-xs text-slate-700 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>

                <div class="mt-3 max-h-[300px] space-y-1.5 overflow-y-auto pr-1">
                    @forelse ($rosters as $roster)
                        <a href="{{ route('counselor.reports.student', array_merge(request()->query(), ['studentRoster' => $roster->student_roster_id])) }}"
                           x-show="matchesNameEl($el)"
                           data-name="{{ \Illuminate\Support\Str::lower($roster->student_name) }}"
                           class="flex items-center justify-between gap-2 rounded-xl border border-transparent px-3 py-2 text-xs transition hover:border-purple-100 hover:bg-[#F7F4FC] dark:hover:border-slate-800 dark:hover:bg-white/[0.03]">
                            <span class="truncate font-semibold text-slate-700 dark:text-slate-200">{{ $roster->student_name }}</span>
                            <span class="shrink-0 text-[10px] text-slate-400">{{ $roster->schoolClass?->class_name ?? '—' }}</span>
                        </a>
                    @empty
                        <p class="rounded-xl border border-dashed border-purple-200 p-6 text-center text-xs text-slate-500 dark:border-purple-900/40 dark:text-slate-400">
                            Belum ada data siswa.
                        </p>
                    @endforelse
                </div>

                <p class="mt-3 border-t border-slate-100 pt-3 text-[10px] leading-relaxed text-slate-400 dark:border-slate-800">
                    Setiap pembukaan laporan individu dan ekspor dicatat di audit tanpa menyertakan isi keluhan pada berkas ekspor.
                </p>
            </div>
        </section>

        <p class="rounded-2xl border border-purple-100 bg-[#EDE5FA]/60 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-purple-900/30 dark:bg-purple-950/20 dark:text-slate-300">
            Halaman Aktivitas menampilkan statistik agregat. Isi keluhan siswa tetap bersifat rahasia dan hanya dapat dibuka melalui laporan individu oleh Guru BK.
        </p>
    </div>
@endsection
