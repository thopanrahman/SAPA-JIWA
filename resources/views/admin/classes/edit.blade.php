@extends('layouts.app')

@section('title', 'Ubah Kelas ' . $class->class_name . ' | SAPA JIWA')
@section('topbar_title', 'Ubah Data Kelas')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.classes.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Manajemen Kelas</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.classes.show', $class) }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">{{ $class->class_name }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Ubah</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <div>
                <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">
                    Ubah Kelas: {{ $class->class_name }}
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    ID #{{ $class->class_id }} | {{ $class->rosters_count }} siswa di roster | {{ $class->activation_codes_count }} kode aktivasi
                </p>
            </div>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $class->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300' }}">
                {{ $class->is_active ? 'Kelas Aktif' : 'Kelas Nonaktif' }}
            </span>
        </div>

        <form method="POST"
              action="{{ route('admin.classes.update', $class) }}"
              class="mt-6 space-y-5"
              x-data="adminClassEditForm"
              data-was-active="{{ $class->is_active ? '1' : '0' }}"
              data-initial-active="{{ old('is_active', $class->is_active) ? '1' : '0' }}"
              @submit="startSubmit">
            @csrf
            @method('PUT')

            <div>
                <label for="class_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Kelas <span class="text-rose-600">*</span>
                </label>
                <input id="class_name"
                       name="class_name"
                       type="text"
                       value="{{ old('class_name', $class->class_name) }}"
                       required
                       maxlength="100"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('class_name') border-rose-500 @enderror">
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
                       value="{{ old('academic_year', $class->academic_year) }}"
                       required
                       maxlength="20"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('academic_year') border-rose-500 @enderror">
                @error('academic_year')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-lg border border-slate-200/80 bg-slate-50/80 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           x-model="isActive"
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#7138D3] focus:ring-[#7C3AED] dark:border-slate-600">
                    <div>
                        <span class="block text-xs font-semibold text-slate-900 dark:text-white">Status Kelas Aktif</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                            Menonaktifkan kelas tidak menghapus data siswa yang sudah ada, tetapi menutup kelas untuk pendaftaran/mutasi baru dan kode aktivasi.
                        </span>
                    </div>
                </label>
            </div>

            <div x-show="showDeactivateWarning"
                 x-cloak
                 class="rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200"
                 role="status">
                <strong>Perhatian:</strong> Anda sedang mengubah kelas ini dari Aktif menjadi Nonaktif. Perubahan nilai sebelum dan sesudah akan dicatat otomatis di Audit Log.
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('admin.classes.show', $class) }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="buttonLabel">Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
