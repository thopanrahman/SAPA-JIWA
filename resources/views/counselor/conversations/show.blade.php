@extends('layouts.app')

@section('title', 'Percakapan — SAPA JIWA')

@section('content')
    @php
        $student = $conversation->student;
        $className = $student?->roster?->schoolClass?->class_name;
        $nis = $student?->roster?->nis;
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('counselor.conversations.index') }}"
               class="text-xs font-medium text-[#7C3AED] hover:underline dark:text-purple-300">
                &larr; Kembali ke daftar percakapan
            </a>

            @if ($activeAssignment === null)
                <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300 dark:ring-[#2D2D3F]">
                    Penugasan Anda sudah berakhir &mdash; hanya baca
                </span>
            @else
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-900">
                    Penugasan aktif sejak {{ $activeAssignment->assigned_at?->format('d/m/Y H:i') }}
                </span>
            @endif
        </div>

        <section class="flex flex-wrap items-center gap-3 rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] sm:p-5">
            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                     alt="Foto profil {{ $student?->name ?? 'Siswa' }}"
                     class="h-full w-full object-cover object-top">
            </div>
            <div class="min-w-0">
                <h1 class="truncate font-heading text-base font-bold text-slate-900 dark:text-white">{{ $student?->name ?? 'Siswa' }}</h1>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Kelas {{ $className ?? '—' }} &middot; NIS {{ $nis ?? '—' }}
                </p>
            </div>

            @if ($student?->roster)
                <a href="{{ route('counselor.students.show', $student->roster) }}"
                   class="ml-auto rounded-xl border border-purple-200 px-3 py-2 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/50 dark:text-purple-300 dark:hover:bg-purple-950/40">
                    Detail siswa
                </a>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]"
                 x-data="chatRoom({{ $conversation->conversation_id }}, {{ auth()->id() }})">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-[#27273A]">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $student?->name ?? 'Siswa' }}</p>
                    <p class="text-[11px] text-slate-400">Anda hanya melihat pesan pada periode penugasan Anda</p>
                </div>

                <p class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium"
                   :class="realtime === 'online'
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                        : (realtime === 'connecting'
                            ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300'
                            : 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300')">
                    <span class="h-1.5 w-1.5 rounded-full"
                          :class="realtime === 'online' ? 'bg-emerald-500' : (realtime === 'connecting' ? 'bg-amber-500' : 'bg-slate-400')"></span>
                    <span x-text="realtime === 'online'
                            ? 'Real-time aktif' + (online.length > 1 ? ' · ' + online.length + ' pengguna' : '')
                            : (realtime === 'connecting' ? 'Menghubungkan real-time…' : 'Mode tanpa real-time')">Menghubungkan real-time…</span>
                </p>
            </header>

            <div class="max-h-[55vh] min-h-[220px] overflow-y-auto px-4 py-4 sm:max-h-[60vh]" x-ref="scroll" data-chat-scroll>
                @include('conversations._timeline', ['timeline' => $timeline, 'hiddenMessages' => $hiddenMessages])
            </div>

            <div class="border-t border-slate-100 px-4 py-3 dark:border-[#27273A]">
                @if ($activeAssignment !== null)
                    @include('conversations._composer', ['conversation' => $conversation])
                @else
                    <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-[#11111B] dark:text-slate-300">
                        Penugasan Anda pada percakapan ini sudah berakhir. Pesan baru tidak dapat dikirim.
                    </p>
                @endif
            </div>
        </section>

        <p class="rounded-2xl bg-[#EDE5FA]/60 p-4 text-[11px] leading-relaxed text-slate-600 dark:bg-purple-950/20 dark:text-slate-300">
            Isi percakapan siswa bersifat rahasia dan tidak boleh disalin ke luar sistem tanpa prosedur yang disetujui sekolah.
            Penandaan prioritas dibuat oleh siswa dan bukan penilaian klinis.
        </p>

        <details class="rounded-2xl border border-slate-200 bg-white p-4 text-sm dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <summary class="cursor-pointer rounded font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:text-slate-200">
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
