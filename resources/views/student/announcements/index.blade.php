@extends('layouts.dashboard')

@section('title', 'Pengumuman — SAPA JIWA')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Pengumuman
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Informasi dan pengumuman resmi dari Guru BK untuk seluruh siswa.
        </p>
    </div>

    <div class="space-y-4">
        @forelse ($announcements as $announcement)
            <article class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs transition-all duration-200 hover:shadow-md dark:border-slate-800 dark:bg-[#1C1C2A]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                        {{ $announcement->title }}
                    </h2>
                    <span class="text-xs text-slate-400 dark:text-slate-500">
                        {{ $announcement->published_at?->format('d/m/Y H:i') }}
                    </span>
                </div>
                <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                    {{ $announcement->content }}
                </p>
                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('student.announcements.show', $announcement) }}"
                       class="inline-flex items-center gap-1.5 text-sm font-bold text-purple-600 transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
                        <span>Baca selengkapnya</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-purple-200/80 bg-white p-10 text-center shadow-xs dark:border-purple-900/40 dark:bg-[#1C1C2A]">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-300">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.388.07-.765.17-1.13.3-.28.1-.53.25-.75.44l-2.02 1.76a.75.75 0 01-1.24-.56V6.22a.75.75 0 011.24-.56l2.02 1.76c.22.19.47.34.75.44.365.13.742.23 1.13.3m0 7.68v-7.68m0 7.68c1.39-.24 2.72-.75 3.91-1.48a12.008 12.008 0 005.25-6.36.75.75 0 00-.7-.98h-8.46m0 8.82V7.02m0 8.82c0 2.21-1.79 4-4 4s-4-1.79-4-4" />
                    </svg>
                </div>
                <h3 class="mt-4 font-heading text-lg font-bold text-slate-900 dark:text-white">Belum Ada Pengumuman</h3>
                <p class="mt-1 text-sm text-slate-500 max-w-sm mx-auto dark:text-slate-400">
                    Saat ini belum ada pengumuman terbaru dari pihak Guru BK.
                </p>
            </div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="mt-6">
            {{ $announcements->links() }}
        </div>
    @endif

</div>
@endsection
