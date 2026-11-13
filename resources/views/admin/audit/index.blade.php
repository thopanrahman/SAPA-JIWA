@extends('layouts.app')

@section('title', 'Audit Log — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Audit log</h1>
            <p class="mt-1 text-sm text-slate-500">Catatan tindakan sensitif. Audit tidak dapat diubah atau dihapus dari aplikasi.</p>
        </div>
        <a href="{{ route('admin.audit.ledger') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Deletion ledger
        </a>
    </div>

    <form method="GET" action="{{ route('admin.audit.index') }}" class="mt-5 flex flex-wrap items-end gap-2">
        <input type="search" name="action" value="{{ $action }}" placeholder="Cari aksi (mis. login)"
               class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm">

        <select name="actor_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="0">Semua aktor</option>
            @foreach ($actors as $actor)
                <option value="{{ $actor->user_id }}" @selected($actorId === $actor->user_id)>{{ $actor->name }}</option>
            @endforeach
        </select>

        <label class="text-xs text-slate-500">
            Dari
            <input type="date" name="from" value="{{ $from }}" class="mt-1 block rounded-lg border border-slate-300 px-2 py-2 text-sm">
        </label>
        <label class="text-xs text-slate-500">
            Sampai
            <input type="date" name="to" value="{{ $to }}" class="mt-1 block rounded-lg border border-slate-300 px-2 py-2 text-sm">
        </label>

        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Filter
        </button>
        <a href="{{ route('admin.audit.index') }}" class="text-xs text-slate-500 hover:underline">Reset</a>
    </form>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Aktor</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Target</th>
                    <th class="px-4 py-3">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $log->occurred_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->actor?->name ?? '—' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $log->action }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">
                            {{ $log->target_type ?? '—' }}{{ $log->target_id ? ' #'.$log->target_id : '' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->result }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada catatan audit yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
