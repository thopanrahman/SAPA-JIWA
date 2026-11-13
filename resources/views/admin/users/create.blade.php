@extends('layouts.app')

@section('title', 'Buat Akun Guru BK — SAPA JIWA')
@section('topbar_title', 'Buat Akun Guru BK')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Manajemen Akun</span>
        </a>
    </div>

    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Buat Akun Baru Guru BK
            </h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Akun akan dibuat dengan status verifikasi email aktif dan password awal. Guru BK diwajibkan mengganti password saat login pertama kali.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="mt-6 space-y-5">
            @csrf

            {{-- Nama Lengkap --}}
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Nama Lengkap Guru BK <span class="text-rose-500">*</span>
                </label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required
                       placeholder="Contoh: Dra. Hj. Nurhaliza, M.Pd."
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Email Akun --}}
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Alamat Email Resmi <span class="text-rose-500">*</span>
                </label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="nama@sekolah.sch.id"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Password Awal --}}
            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Password Awal Sementara <span class="text-rose-500">*</span>
                </label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
                <p class="mt-1 text-[11px] text-slate-400">Minimal 15 karakter sesuai standar keamanan aplikasi.</p>
            </div>

            {{-- Konfirmasi Password --}}
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Ulangi Password Awal <span class="text-rose-500">*</span>
                </label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50">
            </div>

            {{-- Tombol Submit --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#27273A]">
                <a href="{{ route('admin.users.index') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#252538]">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    Simpan Akun Guru BK
                </button>
            </div>
        </form>
    </div>
</div>
@endsection