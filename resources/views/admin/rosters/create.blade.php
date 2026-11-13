@extends('layouts.app')

@section('title', 'Tambah Siswa ke Roster — SAPA JIWA')
@section('topbar_title', 'Tambah Siswa Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rosters.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Roster</span>
        </a>
    </div>

    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Tambah Siswa ke Roster Resmi
            </h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Pendaftaran data siswa secara manual ke dalam buku induk resmi MTs Muhammadiyah 1 Samarinda.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.rosters.store') }}" class="mt-6 space-y-5">
            @csrf

            {{-- NIS --}}
            <div>
                <label for="nis" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Nomor Induk Siswa (NIS) <span class="text-rose-500">*</span>
                </label>
                <input id="nis" name="nis" type="text" value="{{ old('nis') }}" required maxlength="30"
                       placeholder="Contoh: 10293847"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                <p class="mt-1 text-[11px] text-slate-400">NIS harus unik dan tidak dapat diubah lagi setelah disimpan.</p>
            </div>

            {{-- Nama Siswa --}}
            <div>
                <label for="student_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Nama Resmi Siswa <span class="text-rose-500">*</span>
                </label>
                <input id="student_name" name="student_name" type="text" value="{{ old('student_name') }}" required maxlength="150"
                       placeholder="Nama lengkap sesuai akta / kartu keluarga"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Kelas --}}
            <div>
                <label for="class_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Kelas Awal <span class="text-rose-500">*</span>
                </label>
                <select id="class_id" name="class_id" required
                        class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                    <option value="" disabled @selected(!old('class_id'))>-- Pilih Kelas --</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->class_id }}" @selected(old('class_id') == $class->class_id)>
                            {{ $class->class_name }} ({{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-slate-400">Hanya menampilkan kelas berstatus aktif.</p>
            </div>

            {{-- Status Siswa --}}
            <div>
                <label for="student_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Status Siswa <span class="text-rose-500">*</span>
                </label>
                <select id="student_status" name="student_status" required
                        class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                    <option value="active" @selected(old('student_status', 'active') === 'active')>Aktif</option>
                    <option value="inactive" @selected(old('student_status') === 'inactive')>Nonaktif</option>
                    <option value="graduated" @selected(old('student_status') === 'graduated')>Lulus</option>
                </select>
            </div>

            {{-- Tombol Submit --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#27273A]">
                <a href="{{ route('admin.rosters.index') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#252538]">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    Simpan Siswa ke Roster
                </button>
            </div>
        </form>
    </div>
</div>
@endsection