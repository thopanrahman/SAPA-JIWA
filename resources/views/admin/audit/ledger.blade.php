@extends('layouts.app')

@section('title', 'Catatan Penghapusan (Deletion Ledger) — SAPA JIWA')
@section('topbar_title', 'Catatan Penghapusan Permanen')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.audit.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Audit Log</span>
        </a>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Catatan Penghapusan (Deletion Ledger)
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Catatan pseudonim data yang telah dihapus permanen untuk mencegah data yang dihapus muncul kembali saat pemulihan berkas cadangan (restore backup).
            </p>
        </div>
    </div>

    {{-- Tabel Deletion Ledger --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Referensi Pseudonim</th>
                        <th class="px-5 py-3.5">Waktu Penghapusan</th>
                        <th class="px-5 py-3.5">Lingkup Penghapusan</th>
                        <th class="px-5 py-3.5">Pelaku Tindakan</th>
                        <th class="px-5 py-3.5 text-right">Hasil Operasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($entries as $entry)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-3.5 font-mono text-[11px] font-semibold text-[#7C3AED] dark:text-purple-300">
                                {{ $entry->subject_reference }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                {{ $entry->deleted_at ? $entry->deleted_at->format('d/m/Y H:i:s') : '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 dark:text-slate-300 font-medium">
                                {{ $entry->deletion_scope }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-400">
                                {{ $entry->performer?->name ?? 'Sistem Otomatis' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $entry->result }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                Belum ada entri catatan penghapusan permanen.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile View --}}
        <div class="md:hidden divide-y divide-slate-100 dark:divide-[#27273A]">
            @forelse ($entries as $entry)
                <div class="p-4 space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-purple-600 dark:text-purple-300 font-semibold text-[11px]">{{ $entry->subject_reference }}</span>
                        <span class="text-[10px] text-slate-400">{{ $entry->deleted_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="text-xs text-slate-700 dark:text-slate-300">
                        Lingkup: <strong>{{ $entry->deletion_scope }}</strong> &middot; Pelaku: {{ $entry->performer?->name ?? 'Sistem' }}
                    </p>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Belum ada data penghapusan di ledger.
                </div>
            @endforelse
        </div>
    </div>

    @if ($entries->hasPages())
        <div class="mt-4">
            {{ $entries->links() }}
        </div>
    @endif
</div>
@endsection