@extends('layouts.guest')

@section('title', 'Masuk — SAPA JIWA MTs Muhammadiyah 1 Samarinda')
@section('full_page', true)

@section('content')
<div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#F3EBFF] via-[#FAF7FF] to-white px-4 py-12 sm:px-6 lg:px-8 selection:bg-[#7138D3] selection:text-white dark:from-[#161124] dark:via-[#120F1D] dark:to-[#0F0E17]">

    {{-- Ornamen Dekoratif Ungu Lembut --}}
    <div class="pointer-events-none absolute top-12 left-8 text-purple-300/80 sm:left-16 lg:left-24">
        <svg class="h-10 w-10 sm:h-12 sm:w-12 animate-pulse" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
        </svg>
    </div>
    <div class="pointer-events-none absolute top-20 left-1/4 hidden text-purple-400/60 sm:block">
        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
    </div>
    <div class="pointer-events-none absolute top-16 right-8 text-purple-400/70 sm:right-16 lg:right-32">
        <svg class="h-8 w-8" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
    </div>
    <div class="pointer-events-none absolute bottom-10 right-4 h-64 w-64 rounded-full bg-purple-200/40 blur-3xl dark:bg-purple-900/20"></div>
    <div class="pointer-events-none absolute -bottom-10 left-10 h-72 w-72 rounded-full bg-purple-300/25 blur-3xl dark:bg-purple-800/15"></div>

    {{-- Identitas Sekolah & Logo di Tengah Atas Card Login --}}
    <div class="relative z-10 mb-7 text-center">
        <a href="{{ route('home') }}" class="group inline-flex flex-col items-center rounded-2xl p-2 transition-transform hover:scale-[1.02] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7138D3]">
            <div class="mb-3 flex h-20 w-20 items-center justify-center sm:h-24 sm:w-24">
                <img src="{{ asset('assets/brand/logo/logo-sekolah.png') }}"
                     alt="Logo MTs Muhammadiyah 1 Samarinda"
                     class="h-full w-full object-contain drop-shadow-xs">
            </div>
            <p class="text-xs font-bold tracking-[0.18em] text-[#7138D3] uppercase sm:text-sm dark:text-purple-400">
                MTS MUHAMMADIYAH 1 SAMARINDA
            </p>
            <h1 class="font-heading mt-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                SAPA JIWA
            </h1>
            <div class="mx-auto mt-2.5 h-1.5 w-36 rounded-full bg-gradient-to-r from-[#7138D3] to-[#A855F7] transition-all group-hover:w-48 sm:w-44"></div>
        </a>
    </div>

    {{-- Card Login Utama (Ungu & Putih / Dark Ungu) --}}
    <div class="relative z-10 w-full max-w-md rounded-3xl border border-purple-200/80 bg-white p-6 shadow-xl shadow-purple-200/35 sm:p-10 dark:border-purple-900/50 dark:bg-[#1A1429] dark:shadow-none">

        <div class="mb-6">
            <h2 class="font-heading text-2xl font-bold text-slate-900 sm:text-3xl dark:text-white">
                Masuk
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Gunakan akun SAPA JIWA Anda.
            </p>
        </div>

        {{-- Session Status / Pesan Flash (Ungu lembut, tanpa hijau) --}}
        @if (session('status'))
            <div class="mb-4 flex items-center gap-2 rounded-xl border border-purple-200 bg-purple-50 p-3 text-sm font-medium text-[#5B21B6] dark:border-purple-800/60 dark:bg-purple-950/50 dark:text-purple-200" role="status">
                <svg class="h-5 w-5 shrink-0 text-[#7138D3] dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Alert Error Global (jika ada selain email/password) --}}
        @if ($errors->any() && !$errors->has('email') && !$errors->has('password'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200" role="alert">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Login Laravel --}}
        <form method="POST" action="{{ route('login') }}" class="space-y-5"
              x-data="submitState"
              data-idle-label="Masuk"
              data-busy-label="Memproses..."
              @submit="startSubmit">
            @csrf

            {{-- Input Email --}}
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">
                    Email
                </label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#7138D3] dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="username"
                           placeholder="Masukkan email Anda"
                           class="w-full rounded-xl border border-purple-200 bg-white py-3 pr-4 pl-11 text-sm text-slate-800 placeholder-slate-400 shadow-2xs transition-colors focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:border-purple-400 @error('email') border-rose-500 focus:border-rose-500 focus:ring-rose-200 @enderror">
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-rose-500 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Input Password dengan Toggle Alpine.js --}}
            <div x-data="passwordToggle">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">
                    Password
                </label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#7138D3] dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </div>
                    <input id="password"
                           :type="inputType"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan password Anda"
                           class="w-full rounded-xl border border-purple-200 bg-white py-3 pr-11 pl-11 text-sm text-slate-800 placeholder-slate-400 shadow-2xs transition-colors focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:border-purple-400 @error('password') border-rose-500 focus:border-rose-500 focus:ring-rose-200 @enderror">

                    <button type="button"
                            @click="toggle"
                            class="absolute inset-y-0 right-0 flex min-w-[44px] items-center justify-center text-purple-500 hover:text-[#7138D3] focus:outline-none"
                            :aria-label="ariaLabel">
                        <svg x-show="isHidden" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243l4.242 4.242z" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol Utama Masuk --}}
            <div class="pt-2">
                <button type="submit"
                        :disabled="submitting"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#7138D3] py-3.5 px-4 text-sm font-bold text-white shadow-md shadow-purple-700/25 transition-all hover:bg-[#5B21B6] hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-[#7138D3] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-75">
                    <svg x-show="isIdle" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                    <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="buttonLabel">Masuk</span>
                </button>
            </div>
        </form>

        {{-- Tautan Lupa Password, Verifikasi Email & Pendaftaran --}}
        <div class="mt-6 space-y-1 text-center text-sm">
            @if (Route::has('password.request'))
                <div>
                    <a href="{{ route('password.request') }}" class="inline-flex min-h-[44px] items-center px-2 font-medium text-purple-800 transition-colors hover:text-[#7138D3] hover:underline dark:text-purple-300 dark:hover:text-purple-200">
                        Lupa password?
                    </a>
                </div>
            @endif

            <div>
                <a href="{{ route('verification.notice') }}" class="inline-flex min-h-[44px] items-center px-2 font-medium text-slate-600 transition-colors hover:text-[#7138D3] hover:underline dark:text-slate-300 dark:hover:text-purple-300">
                    Belum menerima email verifikasi?
                </a>
            </div>

            <div>
                <p class="text-slate-600 dark:text-slate-300">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center px-1.5 font-bold text-[#7138D3] transition-colors hover:text-[#5B21B6] hover:underline dark:text-purple-300 dark:hover:text-purple-200">
                        Daftar
                    </a>
                </p>
            </div>
        </div>
    </div>

    {{-- Footer Info & Kembali ke Beranda --}}
    <div class="relative z-10 mt-6 text-center">
        <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center gap-1.5 px-2 text-xs font-semibold text-[#7138D3] transition-colors hover:text-[#5B21B6] hover:underline dark:text-purple-300 dark:hover:text-purple-200">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Beranda
        </a>
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
            Bukan layanan darurat. Jika dalam bahaya, segera temui orang dewasa tepercaya atau Guru BK.
        </p>
    </div>
</div>
@endsection
