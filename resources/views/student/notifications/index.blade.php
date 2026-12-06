@extends('layouts.dashboard')

@section('title', 'Notifikasi — SAPA JIWA')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        {{-- Ringkasan & aksi baca semua --}}
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3.5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-heading text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                            Notifikasi
                        </h1>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $unreadCount > 0 ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300' }}">
                            {{ $unreadCount }} belum dibaca
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                        Pemberitahuan aktivitas terbaru untuk akunmu. Notifikasi tidak memuat isi keluhan atau pesan.
                    </p>
                </div>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Tandai semua dibaca</span>
                    </button>
                </form>
            @endif
        </section>

        {{-- Daftar notifikasi --}}
        <section class="space-y-3" aria-label="Daftar Notifikasi Siswa">
            @forelse ($notifications as $notification)
                <article class="rounded-3xl border p-5 shadow-xs transition {{ $notification->read_at
                    ? 'border-purple-100 bg-white dark:border-slate-800 dark:bg-[#1C1C2A]'
                    : 'border-purple-200 bg-[#F3ECFE] dark:border-purple-800/60 dark:bg-purple-950/25' }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 flex-1 items-start gap-3.5">
                            <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl {{ $notification->read_at
                                ? 'bg-slate-100 text-slate-500 dark:bg-[#11111B] dark:text-slate-400'
                                : 'bg-[#7C3AED] text-white shadow-sm shadow-purple-900/20' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </span>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $notification->title }}</h2>
                                    @if ($notification->read_at === null)
                                        <span class="rounded-full bg-[#7C3AED] px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm dark:text-slate-300">{{ $notification->message }}</p>
                                <p class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-500">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if ($notification->read_at === null)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#11111B] dark:text-purple-300 dark:hover:bg-purple-950/40">
                                        Tandai dibaca
                                    </button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                                    Sudah dibaca
                                </span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-purple-200 bg-white p-10 text-center dark:border-purple-900/50 dark:bg-[#1C1C2A]">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">Belum ada notifikasi</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pemberitahuan baru akan muncul di sini.</p>
                </div>
            @endforelse
        </section>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
