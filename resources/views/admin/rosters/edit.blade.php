@extends('layouts.app')

@section('title', 'Koreksi Data & Mutasi Kelas: ' . $roster->student_name . ' | SAPA JIWA')
@section('topbar_title', 'Koreksi Data & Mutasi Kelas')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Roster Siswa</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.show', $roster) }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">{{ $roster->student_name }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Koreksi / Pindah</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Koreksi Data &amp; Perpindahan Kelas</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Perubahan nama, kelas, atau status siswa akan tercatat lengkap (sebelum dan sesudah) di Audit Log.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.rosters.update', $roster) }}"
              class="mt-6 space-y-5"
              x-data="adminRosterEditForm"
              data-initial-status="{{ $roster->student_status }}"
              data-selected-status="{{ old('student_status', $roster->student_status) }}"
              data-has-linked-user="{{ $roster->user_id ? '1' : '0' }}"
              @submit="startSubmit">
            @csrf
            @method('PUT')

            {{-- NIS Read-only --}}
            <div>
                <div class="flex items-center justify-between">
                    <label for="nis_readonly" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nomor Induk Siswa (NIS)
                    </label>
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                        Terkunci (Read-Only)
                    </span>
                </div>
                <input id="nis_readonly"
                       type="text"
                       value="{{ $roster->nis }}"
                       disabled
                       class="mt-1.5 block min-h-[42px] w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 font-mono text-sm font-semibold text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    NIS adalah kunci identitas induk sekolah dan tidak dapat diubah melalui formulir ini.
                </p>
            </div>

            {{-- Nama Resmi --}}
            <div>
                <label for="student_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Resmi Siswa <span class="text-rose-600">*</span>
                </label>
                <input id="student_name"
                       name="student_name"
                       type="text"
                       value="{{ old('student_name', $roster->student_name) }}"
                       required
                       maxlength="150"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white @error('student_name') border-rose-500 @enderror">
                @error('student_name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Perpindahan Kelas --}}
            <div class="rounded-xl border border-purple-200/80 bg-[#EDE5FA]/35 p-4 space-y-4 dark:border-purple-900/50 dark:bg-purple-950/20">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#5B21B6] dark:text-purple-200">Perpindahan Kelas</h2>
                    <p class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300">
                        Riwayat kelas lama akan ditutup otomatis dan riwayat kelas baru dibuka tanpa mengganggu percakapan konseling siswa.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelas Saat Ini</span>
                        <p class="font-heading mt-1 text-base font-bold text-slate-900 dark:text-white">{{ $roster->schoolClass?->class_name ?? '-' }}</p>
                        <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $roster->schoolClass?->academic_year ?? '-' }}</p>
                    </div>

                    <div>
                        <label for="class_id" class="block text-[10px] font-bold uppercase tracking-wider text-[#5B21B6] dark:text-purple-200">
                            Kelas Tujuan <span class="text-rose-600">*</span>
                        </label>
                        <select id="class_id"
                                name="class_id"
                                required
                                class="mt-1 block min-h-[42px] w-full rounded-xl border border-purple-200 bg-white px-3 py-2 text-xs font-semibold text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-purple-800 dark:bg-[#14121F] dark:text-white @error('class_id') border-rose-500 @enderror">
                            @foreach ($classes as $class)
                                <option value="{{ $class->class_id }}" @selected((int) old('class_id', $roster->class_id) === (int) $class->class_id)>
                                    {{ $class->class_name }} ({{ $class->academic_year }}) {{ ! $class->is_active ? '[Nonaktif]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('class_id')
                            <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Status Siswa --}}
            <div>
                <label for="student_status" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Status Siswa <span class="text-rose-600">*</span>
                </label>
                <select id="student_status"
                        name="student_status"
                        x-model="selectedStatus"
                        required
                        class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                    <option value="active">Aktif (Siswa Aktif Belajar)</option>
                    <option value="inactive">Nonaktif (Cuti / Pindah Sekolah)</option>
                    <option value="graduated">Lulus (Tamat Pendidikan)</option>
                </select>
            </div>

            <div x-show="showAccountImpactWarning"
                 x-cloak
                 class="rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200"
                 role="status">
                <strong>Dampak Akses Akun:</strong> Mengubah status menjadi <strong>Nonaktif</strong> atau <strong>Lulus</strong> akan menonaktifkan akun login siswa secara otomatis. Data konseling tetap disimpan sesuai kebijakan retensi.
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('admin.rosters.show', $roster) }}"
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
