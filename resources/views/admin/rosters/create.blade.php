@extends('layouts.app')

@section('title', 'Tambah Siswa ke Roster | SAPA JIWA')
@section('topbar_title', 'Tambah Roster Siswa')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Roster Siswa</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah Manual</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Tambah Siswa ke Roster Resmi</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Data induk ini digunakan untuk memvalidasi registrasi akun siswa. Riwayat kelas awal dan audit log akan dibuat otomatis.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.rosters.store') }}" class="mt-6 space-y-5" x-data="submitState" data-idle-label="Simpan ke Roster" data-busy-label="Menyimpan..." @submit="startSubmit">
            @csrf

            <div>
                <label for="nis" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor Induk Siswa (NIS) <span class="text-rose-600">*</span>
                </label>
                <input id="nis"
                       name="nis"
                       type="text"
                       value="{{ old('nis') }}"
                       required
                       maxlength="30"
                       placeholder="Contoh: 2026001"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('nis') border-rose-500 @enderror">
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">NIS harus unik dan terkunci (read-only) setelah disimpan.</p>
                @error('nis')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Resmi Siswa <span class="text-rose-600">*</span>
                </label>
                <input id="student_name"
                       name="student_name"
                       type="text"
                       value="{{ old('student_name') }}"
                       required
                       maxlength="150"
                       placeholder="Nama lengkap sesuai buku induk sekolah"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('student_name') border-rose-500 @enderror">
                @error('student_name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="class_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Kelas Awal <span class="text-rose-600">*</span>
                </label>
                <select id="class_id"
                        name="class_id"
                        required
                        class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('class_id') border-rose-500 @enderror">
                    <option value="" disabled @selected(! old('class_id'))>Pilih kelas aktif</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->class_id }}" @selected((string) old('class_id') === (string) $class->class_id)>
                            {{ $class->class_name }} ({{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Hanya menampilkan kelas yang berstatus aktif.</p>
                @error('class_id')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student_status" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Status Siswa <span class="text-rose-600">*</span>
                </label>
                <select id="student_status"
                        name="student_status"
                        required
                        class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                    <option value="active" @selected(old('student_status', 'active') === 'active')>Aktif</option>
                    <option value="inactive" @selected(old('student_status') === 'inactive')>Nonaktif</option>
                    <option value="graduated" @selected(old('student_status') === 'graduated')>Lulus</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('admin.rosters.index') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="buttonLabel">Simpan ke Roster</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
