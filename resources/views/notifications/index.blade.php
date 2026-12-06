@extends('layouts.app')

@section('title', 'Notifikasi | SAPA JIWA')
@section('topbar_title', 'Notifikasi Sistem')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $unreadCount }} belum dibaca. Notifikasi tidak memuat isi keluhan atau pesan.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-purple-800/50 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/40">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                <article class="rounded-2xl border p-4 shadow-xs {{ $notification->read_at
                    ? 'border-purple-100 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]'
                    : 'border-purple-200 bg-[#EDE5FA]/60 dark:border-purple-800/50 dark:bg-purple-950/20' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 gap-3">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $notification->read_at
                                ? 'bg-slate-100 text-slate-500 dark:bg-[#27273A] dark:text-slate-400'
                                : 'bg-[#7C3AED] text-white' }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </span>

                            <div class="min-w-0">
                                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $notification->title }}</h2>
                                <p class="mt-1 text-sm leading-relaxed text-slate-700 dark:text-slate-300">{{ $notification->message }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>

                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button type="submit"
                                        class="rounded-lg px-2 py-1 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
                                    Tandai dibaca
                                </button>
                            </form>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#27273A] dark:text-slate-400">
                                Sudah dibaca
                            </span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-purple-200 bg-white p-10 text-center dark:border-purple-800/50 dark:bg-[#1C1C2A]">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">Belum ada notifikasi</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pemberitahuan baru akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        <div>{{ $notifications->links() }}</div>
    </div>
@endsection
