@extends('layouts.bk-dashboard')

@section('title', 'Semua Keluhan — SAPA JIWA')
@section('header_title', 'Semua Keluhan')
@section('header_subtitle', 'Guru BK dapat membaca semua keluhan, termasuk keluhan sebelum penugasannya. Isi keluhan tidak dapat diubah.')

@section('content')
    <div class="space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('counselor.urgent.index') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/50 dark:bg-transparent dark:text-rose-300 dark:hover:bg-rose-950/30">
                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                </svg>
                Pesan Mendesak
            </a>

            <span class="rounded-full bg-[#EDE5FA] px-3 py-1 text-[11px] font-bold text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                {{ $complaints->total() }} keluhan
            </span>
        </div>

        {{-- Filter --}}
        <section class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <form method="GET" action="{{ route('counselor.complaints.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <label class="text-[11px] font-semibold text-slate-500 sm:col-span-2 dark:text-slate-400">
                    Cari
                    <input type="search" name="q" value="{{ $search }}" placeholder="Nama atau NIS"
                           class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>

                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Kelas
                    <select name="class_id"
                            class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                        <option value="0">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->class_id }}" @selected($classId === $class->class_id)>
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
                        @foreach ($categories as $value => $categoryMeta)
                            <option value="{{ $value }}" @selected($category === $value)>{{ $categoryMeta['label'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Dari
                    <input type="date" name="from" value="{{ $from }}"
                           class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>

                <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    Sampai
                    <input type="date" name="to" value="{{ $to }}"
                           class="mt-1 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs text-slate-700 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                </label>

                <label class="flex items-center gap-2 self-end rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-300">
                    <input type="checkbox" name="urgent" value="1" @checked($urgentOnly) class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600">
                    Prioritas saja
                </label>

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center rounded-xl bg-[#7C3AED] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#6D28D9]">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('counselor.complaints.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- Daftar keluhan --}}
        <div class="space-y-3">
            @forelse ($complaints as $complaint)
                @php
                    $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
                    $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
                    $catClass = array_key_exists($complaint->category, $categories) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
                    $student = $complaint->student;
                    $studentName = $student?->name ?? 'Siswa';
                    $className = $student?->roster?->schoolClass?->class_name;
                    $nis = $student?->roster?->nis;
                @endphp
                <article class="rounded-[1.75rem] border bg-white p-5 shadow-xs transition hover:shadow-md {{ $complaint->is_urgent ? 'border-rose-200 dark:border-rose-900/40' : 'border-purple-100 dark:border-slate-800' }} dark:bg-[#1C1C2A]">
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                            <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                                 alt="Foto profil {{ $studentName }}"
                                 class="h-full w-full object-cover object-top">
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $studentName }}</p>
                                <span class="text-[10px] text-slate-400">{{ $className ?? '—' }} &middot; NIS {{ $nis ?? '—' }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[9px] font-bold ring-1 {{ $catClass }} sapa-cat-badge">
                                    {{ $category['label'] }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                                    <img src="{{ asset('assets/emotions/emotion-'.$complaint->feeling.'.png') }}"
                                         alt=""
                                         aria-hidden="true"
                                         class="h-4 w-4 object-contain">
                                    <span>{{ $feeling['label'] }}</span>
                                </span>
                                @if ($complaint->is_urgent)
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">Prioritas</span>
                                @endif
                                <span class="ml-auto text-[10px] text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
                            </div>

                            <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $complaint->content }}</p>

                            <div class="mt-3 flex justify-end">
                                <a href="{{ route('counselor.complaints.show', $complaint) }}"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-2 text-[10px] font-bold text-white transition hover:bg-[#6D28D9]">
                                    Buka Keluhan
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-[1.75rem] border border-dashed border-purple-200 bg-white p-10 text-center dark:border-purple-900/40 dark:bg-[#1C1C2A]">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Tidak ada keluhan yang cocok dengan filter.</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Coba ubah kata kunci, kelas, atau rentang tanggal.</p>
                </div>
            @endforelse
        </div>

        @if ($complaints->hasPages())
            <div>{{ $complaints->links() }}</div>
        @endif
    </div>
@endsection
