@extends('layouts.app')

@section('title', 'Percakapan — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Percakapan</h1>
    <p class="mt-1 text-sm text-slate-500">Satu ruang percakapan permanen untuk mendampingi Anda.</p>

    @if ($activeAssignment)
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Guru BK Anda</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $activeAssignment->teacher?->name ?? '—' }}</p>
                @if ($activeAssignment->teacher?->last_seen_at)
                    <p class="text-xs text-slate-400">
                        Terakhir aktif {{ $activeAssignment->teacher->last_seen_at->diffForHumans() }}
                    </p>
                @endif
            </div>

            <details class="text-sm">
                <summary class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                    Ganti Guru BK
                </summary>
                <form method="POST" action="{{ route('student.conversation.assign') }}" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="teacher_user_id" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\User::where('role', 'counselor')->where('is_active', true)->orderBy('name')->get() as $counselor)
                            <option value="{{ $counselor->user_id }}" @selected($counselor->user_id === $activeAssignment->teacher_user_id)>
                                {{ $counselor->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Simpan</button>
                </form>
                <p class="mt-2 max-w-sm text-xs text-slate-500">
                    Guru BK baru dapat membaca semua keluhan lama, tetapi hanya pesan sejak penugasannya.
                </p>
            </details>
        </div>
    @else
        <div class="mt-5 rounded-xl border border-teal-200 bg-teal-50 p-5">
            <h2 class="text-sm font-semibold text-teal-900">Pilih Guru BK untuk memulai percakapan</h2>
            <p class="mt-1 text-sm text-teal-800">
                Guru BK yang Anda pilih akan mendampingi percakapan ini. Anda dapat menggantinya kapan saja tanpa persetujuan.
            </p>

            @if ($counselors->isEmpty())
                <p class="mt-3 text-sm text-teal-900">Belum ada Guru BK aktif. Hubungi sekolah.</p>
            @else
                <form method="POST" action="{{ route('student.conversation.assign') }}" class="mt-4 flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="teacher_user_id" required class="rounded-lg border border-teal-300 px-3 py-2 text-sm">
                        @foreach ($counselors as $counselor)
                            <option value="{{ $counselor->user_id }}">{{ $counselor->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white">Pilih Guru BK</button>
                </form>
            @endif
        </div>
    @endif

    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4"
         x-data="chatRoom({{ $conversation->conversation_id }}, {{ auth()->id() }})">
        <p class="mb-3 text-xs text-slate-500">
            <span class="mr-1 inline-block h-2 w-2 rounded-full bg-slate-300" :class="online.length > 1 ? 'bg-emerald-500' : ''"></span>
            <span x-text="online.length ? online.length + ' pengguna online' : 'Menunggu koneksi real-time...'">Menunggu koneksi real-time...</span>
        </p>

        @include('conversations._timeline', ['timeline' => $timeline, 'hiddenMessages' => $hiddenMessages])

        @if ($activeAssignment)
            @include('conversations._composer', ['conversation' => $conversation])
        @else
            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                Pilih Guru BK terlebih dahulu untuk mulai mengirim pesan.
            </p>
        @endif
    </div>

    @if ($assignmentHistory->count() > 1)
        <details class="mt-4 rounded-xl border border-slate-200 bg-white p-4 text-sm">
            <summary class="cursor-pointer font-medium text-slate-700">Riwayat Guru BK ({{ $assignmentHistory->count() }})</summary>
            <ul class="mt-3 space-y-2 text-slate-600">
                @foreach ($assignmentHistory as $assignment)
                    <li class="flex flex-wrap items-center justify-between gap-2">
                        <span>{{ $assignment->teacher?->name ?? '—' }}</span>
                        <span class="text-xs text-slate-400">
                            {{ $assignment->assigned_at?->format('d/m/Y') }}
                            &ndash;
                            {{ $assignment->ended_at?->format('d/m/Y') ?? 'sekarang' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
@endsection
