@extends('layouts.dashboard')

@section('title', 'Ruang Chat — SAPA JIWA')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('student.dashboard') }}" class="text-xs font-medium text-[#7C3AED] hover:underline dark:text-purple-300">
                    &larr; Dashboard
                </a>
                <h1 class="mt-1 font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Ruang Chat</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Satu ruang percakapan permanen dengan Guru BK. Isi percakapan bersifat rahasia.
                </p>
            </div>
        </div>

        @if ($activeAssignment)
            <section class="rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] sm:p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                        <img src="{{ asset('assets/pages/profile/guru bk/gambar_guru.png') }}"
                             alt="Ilustrasi Guru BK {{ $activeAssignment->teacher?->name ?? '' }}"
                             class="h-full w-full object-cover object-top">
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Guru BK Anda</p>
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $activeAssignment->teacher?->name ?? '—' }}</p>
                        @if ($activeAssignment->teacher?->last_seen_at)
                            <p class="text-[11px] text-slate-400">
                                Terakhir aktif {{ $activeAssignment->teacher->last_seen_at->diffForHumans() }}
                            </p>
                        @endif
                    </div>

                    <details class="ml-auto">
                        <summary class="cursor-pointer rounded-xl border border-purple-200 px-3 py-2 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-purple-800/50 dark:text-purple-300 dark:hover:bg-purple-950/40">
                            Ganti Guru BK
                        </summary>
                        <form method="POST" action="{{ route('student.conversation.assign') }}" class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            <label for="teacher_user_id" class="sr-only">Pilih Guru BK</label>
                            <select id="teacher_user_id" name="teacher_user_id" required
                                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
                                @foreach ($counselors as $counselor)
                                    <option value="{{ $counselor->user_id }}" @selected($counselor->user_id === $activeAssignment->teacher_user_id)>
                                        {{ $counselor->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                    class="rounded-xl bg-[#7C3AED] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                                Simpan
                            </button>
                        </form>
                        <p class="mt-2 max-w-sm text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Guru BK baru dapat membaca semua keluhan lama, tetapi hanya pesan sejak penugasannya.
                        </p>
                    </details>
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-purple-200 bg-[#EDE5FA]/60 p-5 dark:border-purple-800/50 dark:bg-purple-950/20">
                <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Pilih Guru BK untuk memulai</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Guru BK yang kamu pilih akan mendampingi percakapan ini. Kamu dapat menggantinya kapan saja tanpa persetujuan.
                </p>

                @if ($counselors->isEmpty())
                    <p class="mt-3 rounded-xl bg-white/70 p-3 text-xs text-slate-700 dark:bg-[#11111B] dark:text-slate-300">
                        Belum ada Guru BK aktif. Hubungi pihak sekolah untuk informasi lebih lanjut.
                    </p>
                @else
                    <form method="POST" action="{{ route('student.conversation.assign') }}" class="mt-4 flex flex-wrap items-center gap-2">
                        @csrf
                        <label for="teacher_user_id" class="sr-only">Pilih Guru BK</label>
                        <select id="teacher_user_id" name="teacher_user_id" required
                                class="rounded-xl border border-purple-200 bg-white px-3 py-2 text-sm text-slate-800 dark:border-purple-800/50 dark:bg-[#11111B] dark:text-slate-100">
                            @foreach ($counselors as $counselor)
                                <option value="{{ $counselor->user_id }}">{{ $counselor->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="rounded-xl bg-[#7C3AED] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#6D28D9]">
                            Pilih Guru BK
                        </button>
                    </form>
                @endif
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]"
                 x-data="chatRoom({{ $conversation->conversation_id }}, {{ auth()->id() }})">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-[#27273A]">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $activeAssignment?->teacher?->name ?? 'Ruang percakapan' }}
                    </p>
                    <p class="text-[11px] text-slate-400">Percakapan pribadi 1:1 dengan Guru BK</p>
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
                @if ($activeAssignment)
                    @include('conversations._composer', ['conversation' => $conversation])
                @else
                    <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-[#11111B] dark:text-slate-300">
                        Pilih Guru BK terlebih dahulu untuk mulai mengirim pesan.
                    </p>
                @endif
            </div>
        </section>

        <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
            Jika kamu merasa dalam bahaya segera, hubungi orang dewasa terdekat atau layanan darurat yang berlaku di daerahmu.
            SAPA JIWA bukan layanan darurat.
        </p>

        @if ($assignmentHistory->count() > 1)
            <details class="rounded-2xl border border-slate-200 bg-white p-4 text-sm dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <summary class="cursor-pointer rounded font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:text-slate-200">
                    Riwayat Guru BK ({{ $assignmentHistory->count() }})
                </summary>
                <ul class="mt-3 space-y-2 text-slate-600 dark:text-slate-300">
                    @foreach ($assignmentHistory as $assignment)
                        <li class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 last:border-0 last:pb-0 dark:border-[#27273A]">
                            <span class="text-xs font-medium">{{ $assignment->teacher?->name ?? '—' }}</span>
                            <span class="text-[11px] text-slate-400">
                                {{ $assignment->assigned_at?->format('d/m/Y') }}
                                &ndash;
                                {{ $assignment->ended_at?->format('d/m/Y') ?? 'sekarang' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
@endsection
