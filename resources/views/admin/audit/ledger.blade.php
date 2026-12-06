@extends('layouts.app')

@section('title', 'Deletion Ledger (Catatan Penghapusan) | SAPA JIWA')
@section('topbar_title', 'Deletion Ledger')

@php
    $hasFilters = $search !== '' || $scope !== '' || $performerId > 0 || $from !== '' || $to !== '';
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Deletion Ledger (Tombstone Penghapusan)
                </h1>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700">
                    Hanya Baca
                </span>
            </div>
            <p class="mt-1 max-w-3xl text-sm text-slate-600 dark:text-slate-400">
                Tabel <code class="font-mono text-xs">deletion_ledger_entries</code> menyimpan referensi pseudonim data siswa yang telah dihapus permanen atas keputusan Guru BK, agar data tersebut tidak muncul kembali setelah proses pemulihan (restore) backup lama.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.audit.index') }}"
               class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200">
                Buka Audit Log
            </a>
            <a href="{{ route('admin.backup.index') }}"
               class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#5B21B6]">
                Backup &amp; Pemulihan
            </a>
        </div>
    </div>

    {{-- Ringkasan Ledger --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Entri Ledger</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['total'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Wajib direkonsiliasi pasca-restore backup</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">30 Hari Terakhir</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['last_30_days'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Dalam jendela retensi backup harian</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Penghapusan Terbaru</span>
            <p class="font-mono mt-1 text-sm font-bold text-slate-900 dark:text-white">
                {{ $stats['latest_at'] ? \Illuminate\Support\Carbon::parse($stats['latest_at'])->format('d/m/Y H:i') : 'Belum ada' }}
            </p>
            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Identitas siswa disimpan sebagai pseudonim</p>
        </div>
    </div>

    {{-- Filter Deletion Ledger --}}
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.audit.ledger') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-3">
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Referensi Pseudonim
                </label>
                <input id="q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Contoh: del-..."
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 font-mono text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            <div class="md:col-span-2">
                <label for="scope" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Lingkup
                </label>
                <select id="scope" name="scope"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Lingkup</option>
                    @foreach ($availableScopes as $itemScope)
                        <option value="{{ $itemScope }}" @selected($scope === $itemScope)>{{ $itemScope }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="performed_by" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Pelaku
                </label>
                <select id="performed_by" name="performed_by"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="0">Semua Pelaku</option>
                    @foreach ($performers as $performer)
                        <option value="{{ $performer->user_id }}" @selected($performerId === $performer->user_id)>
                            {{ $performer->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dari</label>
                <input id="from" type="date" name="from" value="{{ $from }}"
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            <div class="md:col-span-1">
                <label for="to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sampai</label>
                <input id="to" type="date" name="to" value="{{ $to }}"
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-2 py-2 text-xs text-slate-900 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit" class="min-h-[40px] flex-1 rounded-xl bg-[#7138D3] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#5B21B6]">
                    Saring
                </button>
                @if ($hasFilters)
                    <a href="{{ route('admin.audit.ledger') }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 dark:border-[#2D2D3F] dark:text-slate-300">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Deletion Ledger --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">ID</th>
                        <th class="px-4 py-3.5">Referensi Pseudonim</th>
                        <th class="px-4 py-3.5">Waktu Penghapusan</th>
                        <th class="px-4 py-3.5">Lingkup Penghapusan</th>
                        <th class="px-4 py-3.5">Dikonfirmasi Oleh</th>
                        <th class="px-5 py-3.5 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($entries as $entry)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="px-5 py-3.5 font-mono text-slate-500 dark:text-slate-400">#{{ $entry->deletion_id }}</td>
                            <td class="px-4 py-3.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">{{ $entry->subject_reference }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                {{ $entry->deleted_at?->format('d/m/Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-slate-700 dark:text-slate-200">{{ $entry->deletion_scope }}</td>
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                {{ $entry->performer?->name ?? 'Sistem / Akun Terhapus' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-[#27273A] dark:text-slate-200">
                                    {{ $entry->result }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                Belum ada entri pada deletion ledger.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($entries as $entry)
                <div class="space-y-1.5 p-4 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-semibold text-[#7138D3] dark:text-purple-300">{{ $entry->subject_reference }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $entry->deleted_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="text-slate-700 dark:text-slate-300">
                        Lingkup: <code class="font-mono">{{ $entry->deletion_scope }}</code> |
                        Pelaku: <strong>{{ $entry->performer?->name ?? 'Sistem' }}</strong>
                    </p>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Belum ada entri deletion ledger.
                </div>
            @endforelse
        </div>
    </div>

    @if ($entries->hasPages())
        <div>{{ $entries->links() }}</div>
    @endif
</div>
@endsection
