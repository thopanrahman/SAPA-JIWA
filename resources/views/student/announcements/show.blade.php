@extends('layouts.app')

@section('title', 'Detail Pengumuman — SAPA JIWA')

@section('content')
    <a href="{{ route('student.announcements.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke pengumuman</a>

    <article class="mt-4 rounded-xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $announcement->title }}</h1>
        <p class="mt-1 text-xs text-slate-400">Diterbitkan {{ $announcement->published_at?->format('d/m/Y H:i') }}</p>
        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $announcement->content }}</p>
    </article>
@endsection
