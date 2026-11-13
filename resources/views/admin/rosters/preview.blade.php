@extends('layouts.app')

@section('title', 'Pratinjau Impor Roster — SAPA JIWA')
@section('topbar_title', 'Pratinjau Validasi Impor')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rosters.import') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Unggah Berkas Lain</span>
        </a>
    </div>

    {{-- Ringkasan Hasil Pemeriksaan --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                    Hasil Pemeriksaan Berkas: {{ $filename }}
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Total {{ $total }} baris data diperiksa &middot;
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ count($valid) }} valid</span> &middot;
                    <span class="font-semibold text-rose-500">{{ count($rowErrors) }} bermasalah</span>.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('admin.rosters.import.confirm') }}">
                    @csrf
                    <button type="submit" @disabled(count($valid) === 0)
                            class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Konfirmasi &amp; Simpan {{ count($valid) }} Baris Valid</span>
                    </button>
                </form>
                <a href="{{ route('admin.rosters.import') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#252538]">
                    Batal
                </a>
            </div>
        </div>

        {{-- Peringatan Baris Bermasalah --}}
        @if (count($rowErrors) > 0)
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50/90 p-4 text-xs dark:border-amber-800/60 dark:bg-amber-950/40">
                <div class="flex items-center gap-2 font-semibold text-amber-900 dark:text-amber-200">
                    <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Baris yang dilewati (Tidak akan disimpan karena tidak valid):</span>
                </div>
                <ul class="mt-2 list-disc space-y-1 pl-6 text-amber-800 dark:text-amber-300">
                    @foreach ($rowErrors as $error)
                        <li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- Tabel Data Baris Valid yang Akan Disimpan --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-[#27273A] flex items-center justify-between">
            <h2 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                Pratinjau Baris Valid (Siap Disimpan)
            </h2>
            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                {{ count($valid) }} Baris Siap Masuk
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Baris</th>
                        <th class="px-5 py-3.5">NIS</th>
                        <th class="px-5 py-3.5">Nama Resmi Siswa</th>
                        <th class="px-5 py-3.5">Kelas &amp; Tahun Ajaran</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($valid as $row)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-3.5 font-mono text-slate-400">{{ $row['row'] }}</td>
                            <td class="px-5 py-3.5 font-mono font-semibold text-[#7C3AED] dark:text-purple-300">
                                {{ $row['nis'] }}
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 dark:text-white">
                                {{ $row['student_name'] }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                {{ $row['class_label'] }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-mono text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $row['student_status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                                Tidak ada baris valid yang ditemukan dalam berkas yang diunggah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection