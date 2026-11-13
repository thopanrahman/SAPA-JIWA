@extends('layouts.app')

@section('title', 'Pesan Motivasi — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pesan motivasi</h1>
    <p class="mt-1 text-sm text-slate-500">Pesan singkat untuk siswa. Tidak memuat data pribadi.</p>

    <form method="POST" action="{{ route('counselor.motivations.store') }}"
          class="mt-5 max-w-2xl space-y-3 rounded-xl border border-slate-200 bg-white p-5">
        @csrf
        <label for="content" class="block text-sm font-medium text-slate-700">Pesan baru</label>
        <textarea id="content" name="content" rows="3" required maxlength="1000"
                  placeholder="Tulis pesan motivasi singkat..."
                  class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200"></textarea>
        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Tambah pesan
        </button>
    </form>

    <div class="mt-6 space-y-3">
        @forelse ($messages as $message)
            <article class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <div class="max-w-2xl">
                    <p class="whitespace-pre-line text-sm text-slate-800">{{ $message->content }}</p>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $message->source_type === 'system' ? 'Bawaan sistem' : ($message->author?->name ?? 'Guru BK') }}
                        &middot; {{ $message->created_at?->format('d/m/Y H:i') }}
                    </p>
                </div>

                @if ($message->source_type !== 'system')
                    <form method="POST" action="{{ route('counselor.motivations.destroy', $message) }}"
                          onsubmit="return confirm('Hapus pesan motivasi ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-medium text-rose-700 hover:underline">Hapus</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">
                Belum ada pesan motivasi.
            </p>
        @endforelse
    </div>

    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
