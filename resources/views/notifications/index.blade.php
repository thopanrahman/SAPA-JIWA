@extends('layouts.app')

@section('title', 'Notifikasi — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $unreadCount }} belum dibaca. Notifikasi tidak memuat isi keluhan atau pesan.
            </p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="mt-5 space-y-3">
        @forelse ($notifications as $notification)
            <article class="rounded-xl border p-4 {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-teal-200 bg-teal-50/50' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $notification->title }}</h2>
                        <p class="mt-1 text-sm text-slate-700">{{ $notification->message }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
                    </div>

                    @if ($notification->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            <button type="submit" class="text-sm font-medium text-teal-700 hover:underline">Tandai dibaca</button>
                        </form>
                    @else
                        <span class="text-xs text-slate-400">Sudah dibaca</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                Belum ada notifikasi.
            </p>
        @endforelse
    </div>

    <div class="mt-6">{{ $notifications->links() }}</div>
@endsection
