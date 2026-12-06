@extends('layouts.app')

@section('title', 'Impor Roster Siswa | SAPA JIWA')
@section('topbar_title', 'Impor Berkas Roster')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Roster Siswa</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Impor Berkas</span>
    </nav>

    <section class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Unggah Berkas Roster (CSV / XLSX)</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Berkas akan divalidasi per baris pada tahap pratinjau. Data tidak langsung disimpan sebelum Anda mengonfirmasi hasil pemeriksaan.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.rosters.import.preview') }}"
              enctype="multipart/form-data"
              class="mt-6 space-y-5"
              x-data="adminRosterImportForm"
              @submit="startSubmit">
            @csrf

            <div>
                <label for="file" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Pilih Berkas Roster <span class="text-rose-600">*</span>
                </label>
                <div class="mt-1.5 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-6 text-center transition hover:border-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F]">
                    <input id="file"
                           name="file"
                           type="file"
                           accept=".csv,.txt,.xlsx,.xls"
                           required
                           @change="handleFileChange"
                           class="sr-only">
                    <label for="file"
                           class="inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-semibold text-[#7138D3] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#1C1C2A] dark:text-purple-300">
                        <span>Pilih Berkas dari Perangkat</span>
                    </label>
                    <p class="mt-2 text-xs font-medium text-slate-700 dark:text-slate-200" x-show="hasFile" x-cloak x-text="fileLabel"></p>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Format yang didukung: CSV, TXT, XLSX, XLS. Ukuran maksimal 5 MB.
                    </p>
                </div>
                @error('file')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.rosters.index') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="buttonLabel">Periksa &amp; Pratinjau</span>
                </button>
            </div>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200/80 bg-white p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Format Kolom yang Wajib Digunakan</h2>
        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Baris pertama berkas harus memuat nama header persis seperti tabel berikut.</p>

        <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200/80 dark:border-[#27273A]">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-2.5">Kolom</th>
                        <th class="px-4 py-2.5">Kewajiban</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-[#27273A] dark:text-slate-300">
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">nis</td>
                        <td class="px-4 py-2.5 font-semibold text-rose-700 dark:text-rose-400">Wajib</td>
                        <td class="px-4 py-2.5">Nomor Induk Siswa unik.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">student_name</td>
                        <td class="px-4 py-2.5 font-semibold text-rose-700 dark:text-rose-400">Wajib</td>
                        <td class="px-4 py-2.5">Nama lengkap resmi siswa.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">class_name</td>
                        <td class="px-4 py-2.5 font-semibold text-rose-700 dark:text-rose-400">Wajib</td>
                        <td class="px-4 py-2.5">Nama kelas yang sudah terdaftar di Manajemen Kelas (contoh: <code class="font-mono">7A</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">academic_year</td>
                        <td class="px-4 py-2.5 font-semibold text-rose-700 dark:text-rose-400">Wajib</td>
                        <td class="px-4 py-2.5">Tahun ajaran sesuai data kelas (contoh: <code class="font-mono">2026/2027</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-semibold text-[#7138D3] dark:text-purple-300">student_status</td>
                        <td class="px-4 py-2.5 text-slate-500 dark:text-slate-400">Opsional</td>
                        <td class="px-4 py-2.5"><code class="font-mono">active</code>, <code class="font-mono">inactive</code>, atau <code class="font-mono">graduated</code> (bawaan: <code class="font-mono">active</code>).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="mt-4 rounded-lg border border-slate-100 bg-slate-50/80 p-3 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
            Impor tidak pernah menghapus akun atau riwayat konseling siswa secara diam-diam. Perpindahan kelas akan dicatat di riwayat kelas dan audit log.
        </p>
    </section>
</div>
@endsection
