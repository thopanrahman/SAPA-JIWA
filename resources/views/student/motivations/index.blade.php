@extends('layouts.app')

@section('title', 'Pesan Motivasi — SAPA JIWA')

@section('content')
    @php
        $studentAvatar = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
    @endphp

    <div class="space-y-6">
        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE5FA] via-[#F2EDFB] to-[#E3D9F6] p-6 shadow-xs dark:border-purple-900/50 dark:from-[#1C1C2A] dark:via-[#1C1C2A] dark:to-purple-950/30 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-5">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1 text-[11px] font-bold text-[#7C3AED] ring-1 ring-purple-200 dark:bg-purple-950/60 dark:text-purple-300 dark:ring-purple-900/60">
                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        <span>Ruang Motivasi</span>
                    </span>
                    <h1 class="mt-3 font-heading text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                        Pesan untuk menguatkan harimu
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        Pesan singkat dari Guru BK dan sistem SAPA JIWA. Bacalah saat kamu butuh sedikit dorongan untuk melangkah.
                    </p>
                </div>

                <div class="relative shrink-0">
                    <div class="h-24 w-24 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-lg dark:border-[#1C1C2A] dark:bg-purple-950/60 sm:h-28 sm:w-28">
                        <img src="{{ $studentAvatar }}"
                             alt="Ilustrasi siswa SAPA JIWA"
                             class="h-full w-full object-cover object-top">
                    </div>
                </div>
            </div>
        </section>

        {{-- Daftar pesan --}}
        <div class="grid gap-4 sm:grid-cols-2">
            @forelse ($messages as $message)
                <article class="flex h-full flex-col justify-between rounded-2xl border border-purple-100 bg-white p-5 shadow-xs transition hover:border-purple-300 hover:shadow-sm dark:border-slate-800 dark:bg-[#1C1C2A] dark:hover:border-purple-800">
                    <div>
                        <svg class="h-7 w-7 text-purple-200 dark:text-purple-900" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                        </svg>
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-100">{{ $message->content }}</p>
                    </div>

                    <div class="mt-4 flex items-center gap-2 border-t border-purple-100 pt-3 dark:border-slate-800">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                {{ $message->source_type === 'system' ? 'Pesan sistem' : ($message->author?->name ?? 'Guru BK') }}
                            </p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">{{ $message->created_at?->format('d M Y') }}</p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-purple-200 bg-white p-10 text-center dark:border-purple-900/50 dark:bg-[#1C1C2A] sm:col-span-2">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada pesan motivasi.</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Guru BK akan menambahkan pesan untukmu nanti.</p>
                </div>
            @endforelse
        </div>

        <div>{{ $messages->links() }}</div>
    </div>
@endsection
