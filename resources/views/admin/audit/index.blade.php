@extends('layouts.app')

@section('title', 'Audit Log Sistem — SAPA JIWA')
@section('topbar_title', 'Aktivitas Sistem & Audit Log')

@section('content')
<div class="space-y-6" x-data="{ selectedMeta: null }">
    {{-- Header & Link Deletion Ledger --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Audit Log Sistem
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Catatan terperinci seluruh tindakan administratif dan operasional penting. Bersifat append-only dan permanen.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.audit.ledger') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-semibold text-[#7C3AED] shadow-xs transition hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-[#252538]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Lihat Catatan Penghapusan (Ledger)</span>
            </a>
        </div>
    </div>

    {{-- Filter Audit Log --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-end gap-3">
            <div class="flex-1">
                <label for="action" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Aksi / Kata Kunci
                </label>
                <input id="action" type="search" name="action" value="{{ $action }}"
                       placeholder="Cari aksi (contoh: user.created, class.updated)..."
                       class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100 dark:focus:ring-purple-900/50">
            </div>

            <div>
                <label for="actor_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Aktor Pengguna
                </label>
                <select id="actor_id" name="actor_id"
                        class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
                    <option value="0">Semua Aktor</option>
                    @foreach ($actors as $actor)
                        <option value="{{ $actor->user_id }}" @selected($actorId === $actor->user_id)>
                            {{ $actor->name }} ({{ $actor->role }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="from" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Dari Tanggal
                </label>
                <input id="from" type="date" name="from" value="{{ $from }}"
                       class="mt-1 block rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-1.5 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
            </div>

            <div>
                <label for="to" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Sampai Tanggal
                </label>
                <input id="to" type="date" name="to" value="{{ $to }}"
                       class="mt-1 block rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-1.5 text-xs text-slate-800 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                    Saring Log
                </button>

                @if ($action !== '' || $actorId > 0 || !empty($from) || !empty($to))
                    <a href="{{ route('admin.audit.index') }}"
                       class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-400 dark:hover:bg-[#252538]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Audit Log --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        {{-- Desktop View --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5 whitespace-nowrap">Waktu &amp; Tanggal</th>
                        <th class="px-5 py-3.5">Aktor</th>
                        <th class="px-5 py-3.5">Jenis Tindakan</th>
                        <th class="px-5 py-3.5">Target Entitas</th>
                        <th class="px-5 py-3.5">Hasil</th>
                        <th class="px-5 py-3.5 text-right">Detail Metadata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $log->occurred_at ? $log->occurred_at->format('d/m/Y H:i:s') : '-' }}
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 dark:text-white">
                                @if ($log->actor)
                                    <div>{{ $log->actor->name }}</div>
                                    <span class="text-[10px] text-purple-600 dark:text-purple-300 font-semibold">{{ $log->actor->role }}</span>
                                @else
                                    <span class="text-slate-400 font-mono">Sistem Otomatis</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono">
                                <span class="inline-flex rounded-lg bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                <span class="font-mono text-[11px] text-slate-700 dark:text-slate-300">
                                    {{ $log->target_type ?? '—' }}
                                    @if ($log->target_id)
                                        <span class="text-slate-400">#{{ $log->target_id }}</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    {{ $log->result ?? 'success' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if (!empty($log->metadata))
                                    <button type="button"
                                            @click="selectedMeta = {{ json_encode($log->metadata) }}"
                                            class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-white px-2 py-1 text-[11px] font-semibold text-[#7C3AED] hover:bg-purple-50 dark:border-purple-800/40 dark:bg-[#1C1C2A] dark:text-purple-300">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Metadata</span>
                                    </button>
                                @else
                                    <span class="text-slate-400 text-[10px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                Tidak ada log aktivitas yang cocok dengan filter yang ditentukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile View --}}
        <div class="md:hidden divide-y divide-slate-100 dark:divide-[#27273A]">
            @forelse ($logs as $log)
                <div class="p-4 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-purple-600 dark:text-purple-300 font-semibold text-[11px]">{{ $log->action }}</span>
                        <span class="text-[10px] text-slate-400">{{ $log->occurred_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="text-xs text-slate-700 dark:text-slate-300">
                        Aktor: <strong>{{ $log->actor?->name ?? 'Sistem' }}</strong>
                        @if ($log->target_type)
                            &middot; Target: <code>{{ $log->target_type }}#{{ $log->target_id }}</code>
                        @endif
                    </div>
                    @if (!empty($log->metadata))
                        <div class="pt-1 flex justify-end">
                            <button type="button" @click="selectedMeta = {{ json_encode($log->metadata) }}"
                                    class="text-[11px] font-semibold text-[#7C3AED] hover:underline">
                                Lihat Metadata &rarr;
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Tidak ada log aktivitas ditemukan.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Pagination --}}
    @if ($logs->hasPages())
        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    @endif

    {{-- Modal Safe Metadata Viewer --}}
    <div x-show="selectedMeta !== null" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div @click.away="selectedMeta = null"
             class="w-full max-w-lg rounded-2xl border border-purple-100 bg-white p-6 shadow-xl dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-[#27273A]">
                <h3 class="font-heading font-bold text-slate-900 dark:text-white text-sm">
                    Detail Metadata Aktivitas
                </h3>
                <button @click="selectedMeta = null" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="mt-4">
                <pre class="max-h-60 overflow-y-auto rounded-xl bg-slate-900 p-4 font-mono text-xs text-purple-300"
                     x-text="JSON.stringify(selectedMeta, null, 2)"></pre>
                <p class="mt-2 text-[11px] text-slate-400">
                    Informasi kredensial, token, dan data percakapan privat otomatis dikecualikan dari metadata audit.
                </p>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="button" @click="selectedMeta = null"
                        class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-semibold text-white">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection