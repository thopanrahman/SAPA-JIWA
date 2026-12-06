@extends('layouts.app')

@section('title', 'Buat Akun Guru BK | SAPA JIWA')
@section('topbar_title', 'Buat Akun Guru BK')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.users.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Manajemen Pengguna</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Buat Akun Guru BK</span>
    </nav>

    <div class="rounded-xl border border-slate-200/80 bg-white p-6 sm:p-8 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">
                Buat Akun Operasional Guru BK
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Peran akun dikunci sebagai <strong>Guru BK</strong>, email otomatis ditandai terverifikasi, dan pengguna diwajibkan mengganti password awal saat login pertama. Pembuatan akun akan dicatat di audit log.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.users.store') }}"
              class="mt-6 space-y-5"
              x-data="adminUserCreateForm"
              data-min-length="{{ config('sapa.password.min_length', 15) }}"
              @submit="startSubmit">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Lengkap Guru BK <span class="text-rose-600">*</span>
                </label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       required
                       maxlength="150"
                       placeholder="Contoh: Dra. Hj. Nurhaliza, M.Pd."
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('name') border-rose-500 @enderror">
                @error('name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Alamat Email Resmi <span class="text-rose-600">*</span>
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       maxlength="255"
                       placeholder="nama@sekolah.sch.id"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('email') border-rose-500 @enderror">
                @error('email')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Password Awal Sementara <span class="text-rose-600">*</span>
                    </label>
                    <button type="button"
                            @click="togglePwd"
                            class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300"
                            x-text="togglePwdLabel">
                        Tampilkan
                    </button>
                </div>
                <input id="password"
                       name="password"
                       :type="pwdInputType"
                       x-model="pwd"
                       required
                       autocomplete="new-password"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50 @error('password') border-rose-500 @enderror">
                <p class="mt-1 text-[11px]"
                   :class="pwdHintClass">
                    Kebijakan password: minimal {{ config('sapa.password.min_length', 15) }} karakter, maksimal {{ config('sapa.password.max_bytes', 72) }} byte.
                    <span x-show="hasPwd" x-cloak class="font-mono font-semibold" x-text="pwdCountLabel"></span>
                </p>
                @error('password')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Ulangi Password Awal <span class="text-rose-600">*</span>
                </label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       :type="pwdInputType"
                       required
                       autocomplete="new-password"
                       class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                Akun siswa tidak dibuat manual dari halaman ini. Siswa mendaftar melalui halaman registrasi menggunakan NIS pada roster resmi dan kode aktivasi kelas yang diterbitkan Guru BK.
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:cursor-not-allowed disabled:opacity-60">
                    <span x-text="buttonLabel">Simpan Akun Guru BK</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
