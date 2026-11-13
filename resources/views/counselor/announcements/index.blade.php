@extends('layouts.app')

@section('title', 'Pengumuman — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengumuman</h1>
            <p class="mt-1 text-sm text-slate-500">Pengumuman yang Anda buat untuk siswa.</p>
        </div>
        <a href="{{ route('counselor.announcements.create') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Buat pengumuman
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Judul</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Dibuat</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($announcements as $announcement)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $announcement->title }}</td>
                        <td class="px-4 py-3">
                            @if ($announcement->published_at)
                                <span class="rounded-full bg-teal-50 px-2 py-1 text-xs font-medium text-teal-700 ring-1 ring-teal-200">
                                    Terbit {{ $announcement->published_at->format('d/m/Y H:i') }}
                                </span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">Draf</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $announcement->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-3">
                                <a href="{{ route('counselor.announcements.edit', $announcement) }}"
                                   class="font-medium text-teal-700 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('counselor.announcements.destroy', $announcement) }}"
                                      onsubmit="return confirm('Hapus pengumuman ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-medium text-rose-700 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada pengumuman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $announcements->links() }}</div>
@endsection
