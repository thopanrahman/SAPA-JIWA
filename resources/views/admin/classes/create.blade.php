@extends('layouts.app')

@section('title', 'Tambah Kelas | SAPA JIWA')
@section('topbar_title', 'Tambah Kelas Baru')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.classes.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Manajemen Kelas</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah Kelas</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Tambah Kelas &amp; Tahun Ajaran</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Kombinasi nama kelas dan tahun ajaran harus unik. Penambahan kelas akan tercatat pada audit log.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.classes.store') }}" class="mt-6 space-y-5" x-data="submitState" data-idle-label="Simpan Kelas" data-busy-label="Menyimpan..." @submit="startSubmit">
            @csrf

            <div>
                <label for="class_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Kelas <span class="text-rose-600">*</span>
                </label>
                <input id="class_name"
                       name="class_name"
                       type="text"
                       value="{{ old('class_name') }}"
                       required
                       maxlength="100"
                       placeholder="Contoh: 7A, 8B, 9C"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('class_name') border-rose-500 @enderror">
                @error('class_name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="academic_year" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tahun Ajaran <span class="text-rose-600">*</span>
                </label>
                <input id="academic_year"
                       name="academic_year"
                       type="text"
                       value="{{ old('academic_year', '2026/2027') }}"
                       required
                       maxlength="20"
                       placeholder="Contoh: 2026/2027"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('academic_year') border-rose-500 @enderror">
                @error('academic_year')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-lg border border-slate-200/80 bg-slate-50/80 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           @checked(old('is_active', true))
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#7138D3] focus:ring-[#7C3AED] dark:border-slate-600">
                    <div>
                        <span class="block text-xs font-semibold text-slate-900 dark:text-white">Status Kelas Aktif</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                            Hanya kelas aktif yang dapat dipilih untuk pendaftaran roster baru, mutasi siswa, dan pembuatan kode aktivasi.
                        </span>
                    </div>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('admin.classes.index') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="buttonLabel">Simpan Kelas</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
