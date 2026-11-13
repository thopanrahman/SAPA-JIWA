@extends('layouts.app')

@section('title', 'Percakapan Siswa — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Percakapan</h1>
    <p class="mt-1 text-sm text-slate-500">
        Anda hanya melihat pesan pada periode penugasan Anda. Keluhan lama tetap dapat dibaca.
    </p>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Siswa</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Pesan terakhir</th>
                    <th class="px-4 py-3">Belum dibaca</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($conversations as $conversation)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $conversation->student?->name ?? 'Siswa' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $conversation->student?->roster?->schoolClass?->class_name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $lastMessages[$conversation->conversation_id]?->created_at?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @php($unread = (int) ($unreadByConversation[$conversation->conversation_id] ?? 0))
                            @if ($unread > 0)
                                <span class="rounded-full bg-rose-50 px-2 py-1 text-xs font-semibold text-rose-700 ring-1 ring-rose-200">
                                    {{ $unread }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('counselor.conversations.show', $conversation) }}"
                               class="font-medium text-teal-700 hover:underline">Buka</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            Belum ada percakapan. Percakapan muncul setelah siswa mengirim keluhan dan memilih Guru BK.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $conversations->links() }}</div>
@endsection
