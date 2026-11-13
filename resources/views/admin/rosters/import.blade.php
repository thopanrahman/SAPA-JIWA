@extends('layouts.app')

@section('title', 'Impor Roster Siswa — SAPA JIWA')
@section('topbar_title', 'Impor Berkas Roster')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rosters.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Roster</span>
        </a>
    </div>

    {{-- Form Unggah Berkas --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Unggah Berkas Roster Siswa
            </h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Unggah berkas CSV atau XLSX berisi data induk siswa. Berkas akan diperiksa sebelum disimpan ke database.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.rosters.import.preview') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
            @csrf

            {{-- Input Berkas --}}
            <div>
                <label for="file" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Pilih Berkas Roster <span class="text-rose-500">*</span>
                </label>
                <div class="mt-1.5 flex justify-center rounded-2xl border-2 border-dashed border-purple-200 px-6 pt-5 pb-6 dark:border-purple-900/50 dark:bg-purple-950/10 hover:border-[#7C3AED] transition">
                    <div class="space-y-2 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300">
                            <label for="file" class="relative cursor-pointer font-semibold text-[#7C3AED] hover:underline focus-within:outline-hidden dark:text-purple-300">
                                <span>Pilih berkas dari komputer</span>
                                <input id="file" name="file" type="file" accept=".csv,.txt,.xlsx,.xls" required class="sr-only">
                            </label>
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Mendukung berkas CSV, TXT, XLSX, atau XLS (Maksimal 5 MB).
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    Lanjutkan ke Pratinjau Impor &rarr;
                </button>
            </div>
        </form>
    </div>

    {{-- Panduan Format Kolom --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] space-y-4">
        <div>
            <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">
                Ketentuan &amp; Format Kolom Berkas
            </h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Baris pertama berkas wajib berupa header kolom dengan nama persis seperti di bawah:
            </p>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-100 dark:border-[#27273A]">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Nama Kolom</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Keterangan &amp; Contoh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 dark:divide-[#27273A] dark:text-slate-300">
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#7C3AED] dark:text-purple-300">nis</td>
                        <td class="px-4 py-2.5"><span class="font-semibold text-rose-500">Wajib</span></td>
                        <td class="px-4 py-2.5">Nomor Induk Siswa unik (contoh: <code>1001</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#7C3AED] dark:text-purple-300">student_name</td>
                        <td class="px-4 py-2.5"><span class="font-semibold text-rose-500">Wajib</span></td>
                        <td class="px-4 py-2.5">Nama lengkap resmi siswa.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#7C3AED] dark:text-purple-300">class_name</td>
                        <td class="px-4 py-2.5"><span class="font-semibold text-rose-500">Wajib</span></td>
                        <td class="px-4 py-2.5">Nama kelas yang sudah terdaftar di sistem (contoh: <code>7A</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#7C3AED] dark:text-purple-300">academic_year</td>
                        <td class="px-4 py-2.5"><span class="font-semibold text-rose-500">Wajib</span></td>
                        <td class="px-4 py-2.5">Tahun ajaran kelas (contoh: <code>2026/2027</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#7C3AED] dark:text-purple-300">student_status</td>
                        <td class="px-4 py-2.5"><span class="text-slate-400">Opsional</span></td>
                        <td class="px-4 py-2.5">Pilihan: <code>active</code>, <code>inactive</code>, <code>graduated</code> (default: active).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="rounded-xl bg-purple-50/50 p-3.5 text-xs text-slate-600 dark:bg-purple-950/20 dark:text-slate-300 flex items-start gap-2.5">
            <svg class="h-4 w-4 text-[#7C3AED] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <strong>Catatan Aman:</strong> Proses impor tidak akan menghapus percakapan konseling yang sudah ada jika siswa lama terdeteksi pindah kelas.
            </div>
        </div>
    </div>
</div>
@endsection