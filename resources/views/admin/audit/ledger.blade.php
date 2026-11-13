@extends('layouts.app')

@section('title', 'Deletion Ledger — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.audit.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke audit log</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Deletion ledger</h1>
    <p class="mt-1 text-sm text-slate-500">
        Catatan pseudonim penghapusan permanen. Dipakai untuk mencegah data muncul kembali setelah restore backup.
    </p>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Referensi</th>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Lingkup</th>
                    <th class="px-4 py-3">Pelaku</th>
                    <th class="px-4 py-3">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($entries as $entry)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $entry->subject_reference }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $entry->deleted_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $entry->deletion_scope }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $entry->performer?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $entry->result }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada entri deletion ledger.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $entries->links() }}</div>
@endsection
