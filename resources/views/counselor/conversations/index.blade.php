@extends('layouts.app')

@section('title', 'Daftar Percakapan — SAPA JIWA')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Percakapan</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Anda hanya melihat pesan pada periode penugasan Anda. Keluhan lama tetap dapat dibaca.
                </p>
            </div>
            <a href="{{ route('counselor.dashboard') }}"
               class="rounded-xl border border-purple-200 px-3 py-2 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/50 dark:text-purple-300 dark:hover:bg-purple-950/40">
                Dashboard
            </a>
        </div>

        <div class="space-y-3">
        @forelse ($conversations as $conversation)
            @php
                $unread = (int) ($unreadByConversation[$conversation->conversation_id] ?? 0);
                $last = $lastMessages[$conversation->conversation_id] ?? null;
                $name = $conversation->student?->name ?? 'Siswa';
                $className = $conversation->student?->roster?->schoolClass?->class_name;
                $studentAvatar = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
            @endphp

            <a href="{{ route('counselor.conversations.show', $conversation) }}"
               class="block rounded-2xl border border-purple-100 bg-white p-4 shadow-xs transition hover:border-purple-300 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:border-purple-700">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                        <img src="{{ $studentAvatar }}"
                             alt="Foto profil {{ $name }}"
                             class="h-full w-full object-cover object-top">
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $name }}</p>
                            @if ($last?->is_urgent)
                                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-900">
                                    Pesan prioritas
                                </span>
                            @endif
                            @if ($unread > 0)
                                <span class="rounded-full bg-[#7C3AED] px-2 py-0.5 text-[10px] font-bold text-white">{{ $unread }} baru</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Kelas {{ $className ?? '—' }}
                            &middot; pesan terakhir {{ $last?->created_at?->diffForHumans() ?? 'belum ada pesan' }}
                        </p>
                    </div>

                    <span class="text-[11px] font-semibold text-[#7C3AED] dark:text-purple-300">Buka &rarr;</span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-purple-200 bg-white p-10 text-center dark:border-purple-800/50 dark:bg-[#1C1C2A]">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M16 3.13a4 4 0 010 7.75M12 3a4 4 0 100 8 4 4 0 000-8z"/>
                    </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">Belum ada percakapan</p>
                <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    Percakapan muncul setelah siswa mengirim keluhan dan memilih Anda sebagai Guru BK.
                </p>
            </div>
        @endforelse
        </div>

        <div>{{ $conversations->links() }}</div>
    </div>
@endsection
