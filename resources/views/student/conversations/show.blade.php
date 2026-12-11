@extends('layouts.dashboard')

@section('title', 'Ruang Chat — SAPA JIWA')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xs font-medium text-[#7C3AED] hover:underline dark:text-purple-300">
                    &larr; Dashboard
                </a>
                <h1 class="mt-1 font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Ruang Chat</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Satu ruang percakapan permanen untuk ceritamu. Isi percakapan bersifat pribadi.
                </p>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]"
                 x-data="chatRoom"
                 data-conversation-id="{{ $conversation->conversation_id }}"
                 data-current-user-id="{{ auth()->id() }}">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-[#27273A]">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Ruang Cerita</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Percakapan pribadi</p>
                </div>

                <p class="flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium"
                   :class="realtimeBadgeClass">
                    <span class="h-1.5 w-1.5 rounded-full"
                          :class="realtimeDotClass"></span>
                    <span x-text="realtimeStatusText">Menghubungkan real-time…</span>
                </p>
            </header>

            <div class="max-h-[58vh] min-h-[260px] overflow-y-auto px-4 py-4 sm:max-h-[60vh]" x-ref="scroll" data-chat-scroll>
                @include('conversations._timeline', ['timeline' => $timeline, 'hiddenMessages' => $hiddenMessages])
            </div>

            <div class="border-t border-slate-100 px-4 py-3.5 dark:border-[#27273A]">
                @include('conversations._composer', ['conversation' => $conversation])
            </div>
        </section>

        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
            Jika kamu merasa dalam bahaya segera, hubungi orang dewasa terdekat atau layanan darurat yang berlaku di daerahmu.
            SAPA JIWA bukan layanan darurat.
        </p>
    </div>
@endsection
