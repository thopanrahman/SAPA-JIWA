@extends('layouts.app')

@section('title', 'Ubah Kelas — SAPA JIWA')
@section('topbar_title', 'Ubah Data Kelas')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.classes.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Kelas</span>
        </a>
    </div>

    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A] flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                    Ubah Kelas: {{ $class->class_name }}
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Tahun Ajaran: {{ $class->academic_year }} &middot; ID: {{ $class->class_id }}
                </p>
            </div>
            <div>
                @if ($class->is_active)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                        Kelas Aktif
                    </span>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-400">
                        Kelas Nonaktif
                    </span>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Nama Kelas --}}
            <div>
                <label for="class_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Nama Kelas <span class="text-rose-500">*</span>
                </label>
                <input id="class_name" name="class_name" type="text"
                       value="{{ old('class_name', $class->class_name) }}" required
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Tahun Ajaran --}}
            <div>
                <label for="academic_year" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Tahun Ajaran <span class="text-rose-500">*</span>
                </label>
                <input id="academic_year" name="academic_year" type="text"
                       value="{{ old('academic_year', $class->academic_year) }}" required
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Status Aktif / Nonaktif --}}
            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $class->is_active))
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#7C3AED] focus:ring-purple-400 dark:border-slate-600">
                    <div>
                        <span class="block text-xs font-semibold text-slate-800 dark:text-white">Status Kelas Aktif</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                            Bila dinonaktifkan, kelas ini tidak dapat dipilih saat mutasi siswa baru maupun pembuatan kode aktivasi kelas.
                        </span>
                    </div>
                </label>
            </div>

            {{-- Informasi Statistik Kelas Terkait --}}
            <div class="rounded-xl border border-purple-100 bg-purple-50/30 p-4 text-xs text-slate-600 dark:border-purple-900/30 dark:bg-purple-950/20 dark:text-slate-300">
                <div class="font-semibold text-slate-800 dark:text-white mb-1">Informasi Keterhubungan Data:</div>
                <ul class="list-disc pl-4 space-y-1 text-[11px]">
                    <li>Perubahan data kelas ini akan tercatat otomatis di Audit Log Sistem.</li>
                    <li>Siswa yang saat ini berada di kelas ini tidak akan dipindahkan otomatis ketika status kelas dinonaktifkan.</li>
                </ul>
            </div>

            {{-- Tombol Submit & Batal --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#27273A]">
                <a href="{{ route('admin.classes.index') }}"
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