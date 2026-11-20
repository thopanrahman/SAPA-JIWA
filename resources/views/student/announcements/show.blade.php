@extends('layouts.dashboard')

@section('title', 'Detail Pengumuman — SAPA JIWA')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <a href="{{ route('student.announcements.index') }}" 
           class="inline-flex items-center gap-2 text-sm font-bold text-purple-600 transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Pengumuman</span>
        </a>
    </div>

    <article class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            {{ $announcement->title }}
        </h1>
        <p class="mt-2 text-xs font-semibold text-purple-600 dark:text-purple-400">
            Diterbitkan {{ $announcement->published_at?->format('d/m/Y H:i') }}
        </p>
        <div class="mt-6 rounded-2xl bg-[#FAF9FC] p-5 sm:p-6 dark:bg-[#161622]">
            <p class="whitespace-pre-line text-sm sm:text-base leading-relaxed text-slate-800 dark:text-slate-200">
                {{ $announcement->content }}
            </p>
        </div>
    </article>

</div>
@endsection
