@extends('layouts.app')

@section('title', 'Ubah Profil Pengelola | SAPA JIWA')
@section('topbar_title', 'Ubah Profil Pengelola')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('profile.show') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Profil Pengelola</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Ubah Profil</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Perbarui Profil Pengelola Sistem</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Perubahan data akan tercatat pada audit log. Jika alamat email diubah, Anda wajib memverifikasi email baru sebelum melanjutkan.
            </p>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5" x-data="submitState" data-idle-label="Simpan Perubahan" data-busy-label="Menyimpan..." @submit="startSubmit">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Lengkap <span class="text-rose-600">*</span>
                </label>
                <input id="name"
                       name="name"
                       type="text"
                       required
                       maxlength="150"
                       value="{{ old('name', $user->name) }}"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('name') border-rose-500 @enderror">
                @error('name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Alamat Email <span class="text-rose-600">*</span>
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       required
                       maxlength="255"
                       value="{{ old('email', $user->email) }}"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('email') border-rose-500 @enderror">
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Mengganti email akan mereset status verifikasi hingga tautan verifikasi pada email baru dibuka.
                </p>
                @error('email')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor Telepon (Opsional)
                </label>
                <input id="phone_number"
                       name="phone_number"
                       type="text"
                       maxlength="30"
                       value="{{ old('phone_number', $user->phone_number) }}"
                       placeholder="Contoh: 0812-3456-7890"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('phone_number') border-rose-500 @enderror">
                @error('phone_number')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                Peran akun (<strong>Pengelola Sistem</strong>) dan status aktif dikunci oleh kebijakan keamanan sistem dan tidak dapat diubah dari formulir ini.
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('profile.show') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:cursor-not-allowed disabled:opacity-60">
                    <span x-text="buttonLabel">Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
