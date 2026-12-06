@extends('layouts.bk-dashboard')

@section('title', 'Percakapan dengan ' . ($conversation->student?->name ?? 'Siswa') . ' — SAPA JIWA')
@section('header_title', 'Percakapan Siswa')
@section('header_subtitle', 'Ruang chat dengan ' . ($conversation->student?->name ?? 'Siswa') . '. Jaga kerahasiaan dan tanggapi dengan empati.')

@section('content')
    @php
        $student = $conversation->student;
        $className = $student?->roster?->schoolClass?->class_name;
        $nis = $student?->roster?->nis;
        $studentAvatar = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
    @endphp

    <div class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="grid min-h-[70vh] grid-cols-1 lg:grid-cols-[340px_minmax(0,1fr)]">

            {{-- Panel daftar percakapan (desktop) --}}
            <aside class="hidden min-h-0 flex-col border-r border-purple-100 lg:flex dark:border-slate-800">
                @include('counselor.conversations._list', [
                    'conversations' => $conversations,
                    'unreadByConversation' => $unreadByConversation,
                    'lastMessages' => $lastMessages,
                    'activeConversationId' => $conversation->conversation_id,
                ])
            </aside>

            {{-- Ruang chat aktif --}}
            <section class="flex min-w-0 flex-col"
                     x-data="chatRoom"
                     data-conversation-id="{{ $conversation->conversation_id }}"
                     data-current-user-id="{{ auth()->id() }}">

                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-purple-100 px-4 py-3 dark:border-slate-800">
                    <div class="flex min-w-0 items-center gap-3">
                        <a href="{{ route('counselor.conversations.index') }}"
                           class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-purple-200 text-[#7C3AED] transition hover:bg-purple-50 lg:hidden dark:border-purple-800/60 dark:text-purple-300 dark:hover:bg-purple-950/40"
                           aria-label="Kembali ke daftar percakapan">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                        </a>

                        <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                            <img src="{{ $studentAvatar }}"
                                 alt="Foto profil {{ $student?->name ?? 'Siswa' }}"
                                 class="h-full w-full object-cover object-top">
                        </div>

                        <div class="min-w-0">
                            <h2 class="truncate text-sm font-extrabold text-slate-900 font-heading dark:text-white">{{ $student?->name ?? 'Siswa' }}</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Kelas {{ $className ?? '—' }} &middot; NIS {{ $nis ?? '—' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($activeAssignment === null)
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300 dark:ring-[#2D2D3F]">
                                Penugasan berakhir &mdash; hanya baca
                            </span>
                        @else
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-900">
                                Penugasan aktif sejak {{ $activeAssignment->assigned_at?->format('d/m/Y H:i') }}
                            </span>
                        @endif

                        @if ($student?->roster)
                            <a href="{{ route('counselor.students.show', $student->roster) }}"
                               class="rounded-xl border border-purple-200 px-3 py-1.5 text-[10px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:text-purple-300 dark:hover:bg-purple-950/40">
                                Detail siswa
                            </a>
                        @endif
                    </div>
                </header>

                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-[#F7F4FC]/60 px-4 py-2 dark:border-slate-800 dark:bg-[#11111B]/40">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Anda hanya melihat pesan pada periode penugasan Anda.</p>

                    <p class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-medium"
                       :class="realtimeBadgeClass">
                        <span class="h-1.5 w-1.5 rounded-full"
                              :class="realtimeDotClass"></span>
                        <span x-text="realtimeStatusText">Menghubungkan real-time…</span>
                    </p>
                </div>

                <div class="min-h-[260px] flex-1 overflow-y-auto px-4 py-4 sm:max-h-[52vh]" x-ref="scroll" data-chat-scroll>
                    @include('conversations._timeline', ['timeline' => $timeline, 'hiddenMessages' => $hiddenMessages])
                </div>

                <div class="border-t border-purple-100 px-4 py-3 dark:border-slate-800">
                    @if ($activeAssignment !== null)
                        @include('conversations._composer', ['conversation' => $conversation])
                    @else
                        <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-[#11111B] dark:text-slate-300">
                            Penugasan Anda pada percakapan ini sudah berakhir. Pesan baru tidak dapat dikirim.
                        </p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <p class="rounded-2xl border border-purple-100 bg-[#EDE5FA]/60 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-purple-900/30 dark:bg-purple-950/20 dark:text-slate-300">
            Isi percakapan siswa bersifat rahasia dan tidak boleh disalin ke luar sistem tanpa prosedur yang disetujui sekolah.
            Penandaan prioritas dibuat oleh siswa dan bukan penilaian klinis.
        </p>

        <details class="rounded-2xl border border-purple-100 bg-white p-4 text-sm dark:border-slate-800 dark:bg-[#1C1C2A]">
            <summary class="cursor-pointer rounded font-bold text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:text-slate-200">
                Periode penugasan Anda ({{ $myAssignments->count() }})
            </summary>
            <ul class="mt-3 space-y-2 text-slate-600 dark:text-slate-300">
                @foreach ($myAssignments as $assignment)
                    <li class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 last:border-0 last:pb-0 dark:border-[#27273A]">
                        <span class="text-xs font-medium">{{ $assignment->assigned_at?->format('d/m/Y H:i') }}</span>
                        <span class="text-[11px] text-slate-400">
                            selesai {{ $assignment->ended_at?->format('d/m/Y H:i') ?? '—' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </details>
    </div>
@endsection
