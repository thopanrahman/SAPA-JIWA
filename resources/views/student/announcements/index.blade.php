@extends('layouts.app')

@section('title', 'Pengumuman — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengumuman</h1>
    <p class="mt-1 text-sm text-slate-500">Informasi dari Guru BK.</p>

    <div class="mt-5 space-y-4">
        @forelse ($announcements as $announcement)
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">{{ $announcement->title }}</h2>
                    <span class="text-xs text-slate-400">{{ $announcement->published_at?->format('d/m/Y H:i') }}</span>
                </div>
                <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $announcement->content }}</p>
                <a href="{{ route('student.announcements.show', $announcement) }}"
                   class="mt-3 inline-block text-sm font-medium text-teal-700 hover:underline">Baca selengkapnya</a>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                Belum ada pengumuman.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $announcements->links() }}</div>
@endsection
