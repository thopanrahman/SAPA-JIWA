@extends('layouts.app')

@section('title', 'Percakapan — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.conversations.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar percakapan</a>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div>
            <h1 class="text-lg font-bold text-slate-900">{{ $conversation->student?->name ?? 'Siswa' }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Kelas {{ $conversation->student?->roster?->schoolClass?->class_name ?? '—' }}
                &middot; NIS {{ $conversation->student?->roster?->nis ?? '—' }}
            </p>
        </div>

        @if ($activeAssignment === null)
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200">
                Penugasan Anda sudah berakhir &mdash; hanya baca
            </span>
        @else
            <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-700 ring-1 ring-teal-200">
                Penugasan aktif sejak {{ $activeAssignment->assigned_at?->format('d/m/Y H:i') }}
            </span>
        @endif
    </div>

    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4"
         x-data="chatRoom({{ $conversation->conversation_id }}, {{ auth()->id() }})">
        <p class="mb-3 text-xs text-slate-500">
            <span class="mr-1 inline-block h-2 w-2 rounded-full bg-slate-300" :class="online.length > 1 ? 'bg-emerald-500' : ''"></span>
            <span x-text="online.length ? online.length + ' pengguna online' : 'Menunggu koneksi real-time...'">Menunggu koneksi real-time...</span>
        </p>

        @include('conversations._timeline', ['timeline' => $timeline, 'hiddenMessages' => $hiddenMessages])

        @if ($activeAssignment !== null)
            @include('conversations._composer', ['conversation' => $conversation])
        @else
            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                Penugasan Anda pada percakapan ini sudah berakhir. Pesan baru tidak dapat dikirim.
            </p>
        @endif
    </div>

    <details class="mt-4 rounded-xl border border-slate-200 bg-white p-4 text-sm">
        <summary class="cursor-pointer font-medium text-slate-700">Periode penugasan Anda ({{ $myAssignments->count() }})</summary>
        <ul class="mt-3 space-y-2 text-slate-600">
            @foreach ($myAssignments as $assignment)
                <li class="flex flex-wrap items-center justify-between gap-2">
                    <span>{{ $assignment->assigned_at?->format('d/m/Y H:i') }}</span>
                    <span class="text-xs text-slate-400">
                        selesai {{ $assignment->ended_at?->format('d/m/Y H:i') ?? '—' }}
                    </span>
                </li>
            @endforeach
        </ul>
    </details>

    <p class="mt-4 text-xs text-slate-500">
        Anda hanya dapat membaca pesan pada periode penugasan di atas. Isi percakapan bersifat rahasia dan tidak boleh
        disalin ke luar sistem tanpa prosedur yang disetujui sekolah.
    </p>
@endsection
