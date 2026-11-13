@extends('layouts.app')

@section('title', 'Kode Aktivasi — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kode aktivasi</h1>
            <p class="mt-1 text-sm text-slate-500">Satu kode aktif per kelas, berlaku tujuh hari.</p>
        </div>
        <a href="{{ route('counselor.activation-codes.create') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Buat kode baru
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Kuota</th>
                    <th class="px-4 py-3">Berlaku sampai</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($codes as $code)
                    @php
                        $status = $code->revoked_at !== null
                            ? 'Dicabut'
                            : ($code->expires_at->isPast() ? 'Kedaluwarsa' : ($code->used_count >= $code->max_uses ? 'Kuota habis' : 'Aktif'));
                        $badge = $status === 'Aktif'
                            ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200'
                            : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $code->schoolClass?->class_name ?? '—' }}
                            <span class="text-xs text-slate-400">({{ $code->schoolClass?->academic_year }})</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $code->used_count }} / {{ $code->max_uses }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $code->expires_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium {{ $badge }}">{{ $status }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('counselor.activation-codes.show', $code) }}" class="font-medium text-teal-700 hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada kode aktivasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $codes->links() }}</div>
@endsection
