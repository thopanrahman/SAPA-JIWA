@extends('layouts.bk-dashboard')

@section('title', 'Kode Aktivasi — SAPA JIWA')
@section('header_title', 'Kode Aktivasi')
@section('header_subtitle', 'Satu kode aktif per kelas, berlaku tujuh hari untuk aktivasi akun siswa.')

@section('content')
    <div class="space-y-5">
        {{-- Baris aksi & informasi --}}
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Daftar Kode Aktivasi Kelas</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Kuota otomatis mengikuti jumlah siswa aktif yang belum memiliki akun pada kelas terpilih.
                    </p>
                </div>
            </div>

            <a href="{{ route('counselor.activation-codes.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Buat kode baru</span>
            </a>
        </section>

        {{-- Tabel kode aktivasi --}}
        <section class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Kuota</th>
                            <th class="px-4 py-3">Berlaku Sampai</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($codes as $code)
                            @php
                                $status = $code->revoked_at !== null
                                    ? 'Dicabut'
                                    : ($code->expires_at->isPast() ? 'Kedaluwarsa' : ($code->used_count >= $code->max_uses ? 'Kuota habis' : 'Aktif'));
                                $badge = $status === 'Aktif'
                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-900'
                                    : ($status === 'Dicabut'
                                        ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-900/60'
                                        : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#11111B] dark:text-slate-300 dark:ring-slate-700');
                            @endphp
                            <tr class="transition-colors hover:bg-[#F7F4FC]/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                    {{ $code->schoolClass?->class_name ?? '—' }}
                                    <span class="ml-1 font-normal text-slate-400">({{ $code->schoolClass?->academic_year }})</span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-700 dark:text-slate-200">{{ $code->used_count }} / {{ $code->max_uses }}</td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $code->expires_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold {{ $badge }}">{{ $status }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('counselor.activation-codes.show', $code) }}"
                                       class="inline-flex items-center gap-1 rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-[11px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#11111B] dark:text-purple-300 dark:hover:bg-purple-950/40">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada kode aktivasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($codes->hasPages())
            <div>{{ $codes->links() }}</div>
        @endif
    </div>
@endsection
