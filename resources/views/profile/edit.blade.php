@extends('layouts.dashboard')

@section('title', 'Profil Saya — SAPA JIWA')

@section('content')
@php
    $user = Auth::user();

    $namaPengguna    = $user->name ?? 'Pengguna SAPA JIWA';
    $emailPengguna   = $user->email ?? '-';
    $peranPengguna   = $user->roleLabel();
    $namaSekolah     = 'MTs Muhammadiyah 1 Samarinda';
    $isAktif         = (bool) ($user->is_active ?? true);
    $terverifikasi   = $user->hasVerifiedEmail();

    $hasPasswordRoute = Route::has('password.change.update') || Route::has('password.update');
@endphp

<div x-data="profileModals"
     data-open-password="{{ ($errors->any() && ($errors->has('current_password') || $errors->has('password') || $errors->updatePassword->any())) ? '1' : '0' }}"
     data-open-photo="{{ $errors->has('avatar') ? '1' : '0' }}"
     class="space-y-8">

    {{-- Navigasi atas konten --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-purple-700 transition-colors hover:text-purple-900 dark:text-purple-400 dark:hover:text-purple-300">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span>Dashboard</span>
            </a>
            <span class="text-slate-400">&gt;</span>
            <span class="font-semibold text-slate-900 dark:text-white">Profil Saya</span>
        </nav>

        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-bold text-purple-700 shadow-2xs transition-colors hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/50">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    {{-- Notifikasi status --}}
    @if (session('status'))
        <div x-data="dismissible" x-show="open" x-transition
             class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
            <button @click="dismiss" class="text-emerald-600 hover:text-emerald-800 dark:text-emerald-400" aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
    @endif

    {{-- Hero profil --}}
    <section aria-label="Banner Profil Saya" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <img src="{{ asset('assets/pages/profile/siswa/fiks/heading_halaman profile.webp') }}"
             data-img-fallback-src="{{ asset('assets/pages/profile/siswa/fiks/heading_halaman profile.png') }}"
             alt="Profil Saya — Kenali dan kelola informasi akunmu di SAPA JIWA."
             class="h-auto w-full rounded-3xl object-cover transition-transform duration-300 hover:scale-[1.005]"
             loading="eager"
             data-img-fallback-sibling="flex">

        <div class="sapa-initially-hidden flex flex-col items-center justify-between gap-8 p-6 sm:p-9 lg:flex-row">
            <div class="max-w-xl">
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                    Profil Saya
                </h1>
                <p class="mt-2.5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                    Kenali dan kelola informasi akunmu di SAPA JIWA.
                </p>
            </div>
        </div>
    </section>

    {{-- Identitas & detail akun --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-purple-950 dark:text-white">Informasi Profil</h2>
                </div>

                <div class="mt-6 flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                    <div class="flex shrink-0 flex-col items-center gap-3.5">
                        <div class="relative h-28 w-28 overflow-hidden rounded-full border-4 border-[#EDE5FA] bg-purple-100 shadow-sm ring-2 ring-purple-400/20 dark:border-purple-900/70 dark:bg-slate-800">
                            <img src="{{ $user->avatarUrl() }}"
                                 alt="Foto profil {{ $namaPengguna }}"
                                 class="h-full w-full object-cover object-top"
                                 data-img-fallback-sibling="flex">
                            <div class="sapa-initially-hidden flex h-full w-full items-center justify-center bg-gradient-to-br from-purple-600 to-indigo-600 text-3xl font-extrabold text-white">
                                {{ strtoupper(substr($namaPengguna, 0, 1)) }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2">
                            <button type="button"
                                    @click="openPhoto"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-700 transition-colors hover:bg-purple-100 dark:border-purple-800/70 dark:bg-purple-950/60 dark:text-purple-300 dark:hover:bg-purple-900/60">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                </svg>
                                <span>{{ $user->hasCustomAvatar() ? 'Ganti Foto' : 'Unggah Foto' }}</span>
                            </button>

                            @if ($user->hasCustomAvatar())
                                <form method="POST" action="{{ route('profile.photo.destroy') }}" data-confirm="Hapus foto profil dan kembalikan ke avatar bawaan?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-400 dark:hover:bg-rose-950/60">
                                        <span>Hapus Foto</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="flex-1 text-center sm:text-left">
                        <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ $namaPengguna }}
                        </h3>

                        <div class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-[#DDF3D2] px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $isAktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>

                        <dl class="mt-5 space-y-2.5 text-sm">
                            <div class="flex items-center justify-center gap-2 sm:justify-start">
                                <dt class="flex items-center gap-1.5 font-semibold text-purple-800 dark:text-purple-300">
                                    <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Peran :</span>
                                </dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $peranPengguna }}</dd>
                            </div>

                            <div class="flex items-start justify-center gap-2 sm:justify-start">
                                <dt class="flex shrink-0 items-center gap-1.5 font-semibold text-purple-800 dark:text-purple-300">
                                    <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 10.5V11.25m-15 0V19.5" />
                                    </svg>
                                    <span>Sekolah :</span>
                                </dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $namaSekolah }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </section>

        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-purple-950 dark:text-white">Detail Akun</h2>
                </div>

                <dl class="mt-6 space-y-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                            <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                            <span>Email Akun :</span>
                        </dt>
                        <dd class="break-all font-medium text-slate-700 dark:text-slate-300">{{ $emailPengguna }}</dd>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                            <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Status Email :</span>
                        </dt>
                        <dd class="font-bold {{ $terverifikasi ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                            {{ $terverifikasi ? 'Terverifikasi' : 'Belum terverifikasi' }}
                        </dd>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                            <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Status Akun :</span>
                        </dt>
                        <dd class="font-bold text-emerald-600 dark:text-emerald-400">{{ $isAktif ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                </dl>

                <p class="mt-6 rounded-2xl bg-[#EDE5FA]/70 px-4 py-3 text-xs leading-relaxed font-medium text-purple-900 dark:bg-slate-800/80 dark:text-purple-200">
                    Peran akun ditentukan saat pendaftaran dan tidak dapat diubah dari halaman profil.
                    Jika email diubah, verifikasi ulang diperlukan sebelum memakai aplikasi kembali.
                </p>
            </div>
        </section>
    </div>

    {{-- Pengaturan akun & keamanan --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-purple-950 dark:text-white">Ubah Informasi Akun</h2>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-300">Nama lengkap</label>
                    <input id="name" name="name" type="text" required maxlength="150"
                           value="{{ old('name', $user->name) }}"
                           autocomplete="name"
                           class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-300">Email aktif</label>
                    <input id="email" name="email" type="email" required maxlength="255"
                           value="{{ old('email', $user->email) }}"
                           autocomplete="email"
                           class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone_number" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-300">Nomor telepon (opsional)</label>
                    <input id="phone_number" name="phone_number" type="text" maxlength="30"
                           value="{{ old('phone_number', $user->phone_number) }}"
                           autocomplete="tel"
                           class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('phone_number')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <span>Simpan Perubahan</span>
                </button>
            </form>
        </section>

        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </div>
                            <h2 class="text-xl font-bold text-purple-950 dark:text-white">Keamanan Akun</h2>
                        </div>

                        <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Jaga keamanan akunmu dengan menggunakan kata sandi yang kuat dan tidak membagikannya kepada orang lain.
                        </p>

                        <div class="mt-4">
                            <button type="button"
                                    @click="openStudentPassword"
                                    class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <span>Ganti Password</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="hidden w-20 shrink-0 items-center justify-center sm:flex sm:w-24">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/asset_gembok.png') }}"
                             alt="Ilustrasi Gembok Keamanan"
                             class="h-auto w-full object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105"
                             data-img-fallback-sibling="block">

                        <svg class="sapa-initially-hidden h-20 w-20" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M26 36V26C26 18.268 32.268 12 40 12C47.732 12 54 18.268 54 26V36" stroke="#7C3AED" stroke-width="6" stroke-linecap="round"/>
                            <rect x="18" y="34" width="44" height="34" rx="10" fill="#A855F7"/>
                            <circle cx="40" cy="48" r="4" fill="#EDE5FA"/>
                            <path d="M40 52V58" stroke="#EDE5FA" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-5 flex items-start gap-3 rounded-2xl border border-rose-200/80 bg-rose-50/90 p-4 text-xs leading-relaxed text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-200">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <span class="font-medium">Jika menemukan aktivitas mencurigakan, segera ganti password dan laporkan kendala dari menu Lapor Kendala.</span>
                </div>
            </div>

            <div class="mt-6 flex justify-center sm:justify-start">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-300 bg-white px-5 py-2.5 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-500 dark:border-rose-800/70 dark:bg-rose-950/30 dark:text-rose-400 dark:hover:bg-rose-950/60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        </section>
    </div>

    <x-profil.ganti-password-modal :has-password-route="$hasPasswordRoute" />
    <x-profil.ubah-foto-modal :has-photo-route="Route::has('profile.photo.update')" />

</div>
@endsection
