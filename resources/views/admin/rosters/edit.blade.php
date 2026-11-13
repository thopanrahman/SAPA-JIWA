@extends('layouts.app')

@section('title', 'Koreksi Data Siswa: ' . $roster->student_name . ' — SAPA JIWA')
@section('topbar_title', 'Koreksi Data & Perpindahan Kelas')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rosters.show', $roster) }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Detail Siswa</span>
        </a>
    </div>

    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Koreksi Data &amp; Pindah Kelas Siswa
            </h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Perbarui nama resmi, ubah status, atau lakukan perpindahan kelas secara individual melalui layanan sistem.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.rosters.update', $roster) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- NIS (Read-only / Terkunci) --}}
            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Nomor Induk Siswa (NIS)
                    </label>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Terkunci (Read-Only)
                    </span>
                </div>
                <input type="text" value="{{ $roster->nis }}" disabled
                       class="mt-1.5 block w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 font-mono text-sm font-semibold text-slate-600 dark:border-[#27273A] dark:bg-[#252538] dark:text-slate-300">
                <p class="mt-1 text-[11px] text-slate-400">
                    Sesuai ketentuan sistem, NIS adalah kunci otoritatif identitas siswa sekolah dan tidak dapat diedit secara langsung dari formulir ini.
                </p>
            </div>

            {{-- Nama Resmi Siswa --}}
            <div>
                <label for="student_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Nama Resmi Siswa <span class="text-rose-500">*</span>
                </label>
                <input id="student_name" name="student_name" type="text"
                       value="{{ old('student_name', $roster->student_name) }}" required maxlength="150"
                       placeholder="Nama lengkap sesuai data resmi sekolah"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                <p class="mt-1 text-[11px] text-slate-400">Koreksi ejaan nama jika ada kesalahan pengetikan pada data buku induk.</p>
            </div>

            {{-- Bagian Perpindahan Kelas Individual --}}
            <div class="rounded-2xl border border-purple-100 bg-[#EDE5FA]/30 p-5 dark:border-purple-900/40 dark:bg-purple-950/20 space-y-4">
                <div class="flex items-center gap-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#7C3AED] text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#7C3AED] dark:text-purple-300">
                            Perpindahan Kelas Individual
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Pilih kelas baru bila siswa dipindahkan. Riwayat mutasi akan dibuat secara otomatis.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Kelas Asal --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Kelas Asal (Saat Ini)</span>
                        <p class="mt-1 font-heading text-base font-bold text-slate-900 dark:text-white">
                            {{ $roster->schoolClass?->class_name ?? '—' }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Tahun Ajaran {{ $roster->schoolClass?->academic_year ?? '—' }}
                        </p>
                    </div>

                    {{-- Kelas Tujuan --}}
                    <div>
                        <label for="class_id" class="block text-[10px] font-bold uppercase tracking-wider text-[#7C3AED] dark:text-purple-300">
                            Kelas Tujuan Baru <span class="text-rose-500">*</span>
                        </label>
                        <select id="class_id" name="class_id" required
                                class="mt-1 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-900 shadow-2xs focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-purple-800 dark:bg-[#1C1C2A] dark:text-white">
                            @foreach ($classes as $class)
                                <option value="{{ $class->class_id }}" @selected((int) old('class_id', $roster->class_id) === (int) $class->class_id)>
                                    {{ $class->class_name }} ({{ $class->academic_year }}) {{ ! $class->is_active ? '[Nonaktif]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400">Hanya kelas aktif yang dapat menerima siswa.</p>
                    </div>
                </div>

                {{-- Catatan Keamanan Konseling --}}
                <div class="flex items-start gap-2 rounded-xl bg-white/80 p-3 text-xs text-slate-600 dark:bg-[#1C1C2A]/80 dark:text-slate-300 border border-purple-100 dark:border-[#2D2D3F]">
                    <svg class="h-4 w-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span class="text-[11px]">
                        <strong>Jaminan Integritas:</strong> Riwayat percakapan konseling, keluhan, maupun pesan siswa tetap utuh dan tidak akan diubah atau dihapus saat siswa berpindah kelas.
                    </span>
                </div>
            </div>

            {{-- Status Siswa --}}
            <div>
                <label for="student_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Status Siswa <span class="text-rose-500">*</span>
                </label>
                <select id="student_status" name="student_status" required
                        class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                    <option value="active" @selected(old('student_status', $roster->student_status) === 'active')>Aktif (Siswa Aktif Belajar)</option>
                    <option value="inactive" @selected(old('student_status', $roster->student_status) === 'inactive')>Nonaktif (Cuti / Pindah Sekolah)</option>
                    <option value="graduated" @selected(old('student_status', $roster->student_status) === 'graduated')>Lulus (Tamat Pendidikan)</option>
                </select>
                <p class="mt-1 text-[11px] text-slate-400">
                    Jika status diubah menjadi "Lulus" atau "Nonaktif", akun login siswa otomatis akan dinonaktifkan demi tata kelola akses.
                </p>
            </div>

            {{-- Tombol Submit --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#27273A]">
                <a href="{{ route('admin.rosters.show', $roster) }}"
                   class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#252538]">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection