@extends('layouts.app')

@section('title', 'Pesan Motivasi — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pesan motivasi</h1>
    <p class="mt-1 text-sm text-slate-500">Pesan singkat dari Guru BK untuk menguatkan hari Anda.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        @forelse ($messages as $message)
            <article class="rounded-xl border border-teal-100 bg-teal-50/60 p-5">
                <p class="whitespace-pre-line text-sm leading-relaxed text-teal-900">{{ $message->content }}</p>
                <p class="mt-3 text-xs text-teal-700/70">
                    {{ $message->source_type === 'system' ? 'Pesan sistem' : ($message->author?->name ?? 'Guru BK') }}
                </p>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600 sm:col-span-2">
                Belum ada pesan motivasi.
            </p>
        @endforelse
    </div>

    <div class="mt-6">{{ $messages->links() }}</div>
@endsection
