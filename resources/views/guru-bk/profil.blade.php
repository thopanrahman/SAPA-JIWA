@extends('layouts.bk-dashboard')

@section('title', 'Profil Guru BK — SAPA JIWA')

@section('header_title', 'Profil Guru BK')
@section('header_subtitle', 'Kenali dan kelola informasi akun Guru BK di SAPA JIWA.')

@section('content')
@php
    $displayName  = $user->name ?? 'Guru BK';
    $emailAkun    = $user->email ?? 'Belum tersedia';
    $nipGuru      = $user->nip ?? 'Belum terdata';
    $phoneNumber  = $user->phone_number ?? 'Belum diisi';
    $isActive     = (bool) ($user->is_active ?? true);
    $statusTeks   = $isActive ? 'Aktif' : 'Nonaktif';
    $emailVerified = $user->email_verified_at !== null;

    $lastSeen = $user->last_seen_at ?? $user->updated_at ?? null;
    $lastSeenStr = $lastSeen
        ? \Carbon\Carbon::parse($lastSeen)->locale('id')->translatedFormat('l, d M Y H:i')
        : 'Belum tercatat';

    $joinedAt = $user->created_at
        ? \Carbon\Carbon::parse($user->created_at)->locale('id')->translatedFormat('d M Y')
        : 'Belum tercatat';

    $guruAvatar  = asset('assets/pages/profile/guru bk/gambar_guru.png');
    $guruAvatar2 = asset('assets/pages/profile/guru bk/gambar_guru_2.png');
    $headingImage = asset('assets/pages/profile/guru bk/heading_guru_bk.png');

    $routeDashboard = Route::has('counselor.dashboard') ? route('counselor.dashboard') : '#';
    $hasProfileUpdateRoute = Route::has('profile.update');
    $hasPasswordRoute = Route::has('password.change.update');

    $editModalOpen = $errors->has('name') || $errors->has('email') || $errors->has('phone_number');
    $passwordModalOpen = $errors->hasAny(['current_password', 'password', 'password_confirmation']);
@endphp

<div x-data="{
        editModalOpen: {{ $editModalOpen ? 'true' : 'false' }},
        passwordModalOpen: {{ $passwordModalOpen ? 'true' : 'false' }}
     }"
     class="space-y-6">

    {{-- =====================================================================
         HERO: BREADCRUMB, JUDUL, DAN ILUSTRASI HEADING GURU BK
    ====================================================================== --}}
    <section class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#EDE5FA]/85 via-white to-purple-50/70 shadow-xs dark:border-purple-900/50 dark:from-[#1C1C2A] dark:via-[#1C1C2A] dark:to-purple-950/30">
        <div class="grid grid-cols-1 items-center lg:grid-cols-12">
            <div class="p-6 sm:p-8 lg:col-span-7">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ $routeDashboard }}" class="inline-flex items-center gap-1.5 text-[#7C3AED] transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <span class="text-slate-400">/</span>
                    <span class="text-slate-800 dark:text-slate-200">Profil Guru BK</span>
                </nav>

                <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl dark:text-white font-heading">
                    Profil Guru BK
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Kelola identitas dan keamanan akun pendampingan Anda. Foto profil menggunakan ilustrasi resmi Guru BK SAPA JIWA.
                </p>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EDE5FA] px-3 py-1 text-xs font-bold text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        <span>Guru BK</span>
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#DDF3D2] px-3 py-1 text-xs font-bold text-emerald-900 dark:bg-emerald-950/80 dark:text-emerald-300">
                        <span class="h-2 w-2 rounded-full {{ $isActive ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-rose-500' }}"></span>
                        <span>{{ $statusTeks }}</span>
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 bg-white/70 px-3 py-1 text-xs font-semibold text-slate-600 dark:border-purple-900/60 dark:bg-[#1C1C2A] dark:text-slate-300">
                        NIP {{ $nipGuru }}
                    </span>
                </div>
            </div>

            <div class="relative flex items-end justify-center pb-0 lg:col-span-5 lg:justify-end">
                <img src="{{ $headingImage }}"
                     alt="Ilustrasi Guru BK berjilbab mendampingi siswa"
                     class="h-48 w-auto max-w-full object-contain mix-blend-multiply sm:h-60 lg:h-64 lg:pr-2 dark:mix-blend-normal dark:opacity-85 dark:brightness-90"
                     onerror="this.style.display='none'">
            </div>
        </div>
    </section>

    {{-- Notifikasi flash --}}
    @if (session('status') || session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition
             class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-[#DDF3D2]/80 px-4 py-3 text-xs font-semibold text-emerald-950 dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-200">
            <span>{{ session('success') ?? session('status') }}</span>
            <button type="button" @click="show = false" class="text-emerald-800 hover:opacity-75 dark:text-emerald-300" aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- =====================================================================
         BARIS ATAS: KARTU PROFIL, INFORMASI PROFIL, DAN KEAMANAN AKUN
    ====================================================================== --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- 1. Kartu profil utama --}}
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/80 bg-white p-6 shadow-xs xl:col-span-4 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex flex-col items-center text-center">
                <div class="relative">
                    {{-- Foto utama Guru BK berjilbab, bulat --}}
                    <div class="h-36 w-36 overflow-hidden rounded-full border-4 border-[#EDE5FA] bg-[#EDE5FA] shadow-lg shadow-purple-900/10 dark:border-purple-900/70 dark:bg-purple-950/70">
                        <img src="{{ $guruAvatar }}"
                             alt="Foto profil {{ $displayName }}"
                             class="h-full w-full object-cover object-top"
                             onerror="this.parentElement.classList.add('bg-[#EDE5FA]'); this.style.display='none';">
                    </div>

                    {{-- Foto kedua, juga bulat, sebagai aksen --}}
                    <div class="absolute -bottom-1 -left-2 h-14 w-14 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-md dark:border-[#1C1C2A] dark:bg-purple-950/70"
                         title="Ilustrasi Guru BK SAPA JIWA">
                        <img src="{{ $guruAvatar2 }}"
                             alt="Ilustrasi Guru BK"
                             class="h-full w-full object-cover"
                             onerror="this.parentElement.style.display='none'">
                    </div>

                    <button type="button"
                            @click="editModalOpen = true"
                            title="Ubah informasi profil"
                            aria-label="Ubah informasi profil"
                            class="absolute right-0 bottom-0 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-[#7C3AED] text-white shadow-sm transition-colors hover:bg-purple-700 dark:border-[#1C1C2A]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.875 4.5" />
                        </svg>
                    </button>
                </div>

                <h2 class="mt-4 text-xl font-extrabold text-slate-900 dark:text-white font-heading">{{ $displayName }}</h2>
                <p class="mt-0.5 max-w-full truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $emailAkun }}</p>

                <div class="mt-3.5 flex flex-wrap items-center justify-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EDE5FA] px-3 py-1 text-xs font-bold text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        <span>Guru BK</span>
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#DDF3D2] px-3 py-1 text-xs font-bold text-emerald-900 dark:bg-emerald-950/80 dark:text-emerald-300">
                        <span class="h-2 w-2 rounded-full {{ $isActive ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-rose-500' }}"></span>
                        <span>{{ $statusTeks }}</span>
                    </span>
                </div>
            </div>

            <div class="mt-6 border-t border-purple-100 pt-4 text-center dark:border-slate-800">
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Guru Bimbingan dan Konseling SAPA JIWA</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">MTs Muhammadiyah 1 Samarinda</p>
                <p class="mt-2 text-[11px] text-slate-400 dark:text-slate-500">Bergabung sejak {{ $joinedAt }}</p>
            </div>
        </section>

        {{-- 2. Informasi profil --}}
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/80 bg-white p-6 shadow-xs xl:col-span-4 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white font-heading">Informasi Profil</h2>
                    </div>

                    <button type="button"
                            @click="editModalOpen = true"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-2 text-xs font-bold text-white shadow-2xs transition-colors hover:bg-purple-700">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                        </svg>
                        <span>Edit Profil</span>
                    </button>
                </div>

                <dl class="mt-5 divide-y divide-slate-100 text-xs sm:text-sm dark:divide-slate-800/80">
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">Nama Lengkap</dt>
                        <dd class="max-w-[55%] truncate text-right font-bold text-slate-900 dark:text-white">{{ $displayName }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">Email Akun</dt>
                        <dd class="max-w-[55%] truncate text-right font-medium text-slate-700 dark:text-slate-300">{{ $emailAkun }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">NIP</dt>
                        <dd class="text-right font-medium text-slate-700 dark:text-slate-300">{{ $nipGuru }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">Nomor Telepon</dt>
                        <dd class="text-right font-medium text-slate-700 dark:text-slate-300">{{ $phoneNumber }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">Peran</dt>
                        <dd class="text-right font-bold text-[#7C3AED] dark:text-purple-300">Guru BK</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="font-semibold text-slate-500 dark:text-slate-400">Status Akun</dt>
                        <dd class="inline-flex items-center gap-1.5 text-right font-bold {{ $isActive ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            <span class="h-2 w-2 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span>{{ $statusTeks }}</span>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="mt-4 flex items-center gap-2 rounded-2xl bg-[#EDE5FA]/70 px-3.5 py-2.5 text-xs font-medium text-purple-950 dark:bg-purple-950/40 dark:text-purple-200">
                <svg class="h-4 w-4 shrink-0 text-[#7C3AED] dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <span>Peran, NIP, dan hak akses dikelola oleh sistem sekolah.</span>
            </div>
        </section>

        {{-- 3. Keamanan akun --}}
        <section class="relative flex flex-col justify-between overflow-hidden rounded-3xl border border-purple-200/80 bg-white p-6 shadow-xs xl:col-span-4 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <svg class="pointer-events-none absolute -right-4 -bottom-4 h-32 w-32 text-[#7C3AED]/10 dark:text-purple-400/10" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                <path d="M50 10L18 23V48C18 69.5 31.6 88.5 50 95C68.4 88.5 82 69.5 82 48V23L50 10Z" fill="currentColor" />
                <rect x="38" y="46" width="24" height="20" rx="5" stroke="currentColor" stroke-width="4" />
                <path d="M43 46V39C43 35.1 46.1 32 50 32C53.9 32 57 35.1 57 39V46" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
            </svg>

            <div class="relative">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white font-heading">Keamanan Akun</h2>
                </div>

                <p class="mt-4 text-xs leading-relaxed text-slate-600 sm:text-sm dark:text-slate-300">
                    Jaga keamanan akun Guru BK dengan kata sandi yang kuat dan tidak membagikannya kepada siapa pun.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full {{ $emailVerified ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' }} px-2.5 py-1 text-[11px] font-semibold">
                        <span class="h-1.5 w-1.5 rounded-full {{ $emailVerified ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $emailVerified ? 'Email terverifikasi' : 'Email belum terverifikasi' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                        Sesi ini aktif
                    </span>
                </div>

                <div class="mt-5 space-y-3">
                    <button type="button"
                            @click="passwordModalOpen = true"
                            class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#7C3AED] px-4 py-3 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700 sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <span>Ganti Password</span>
                    </button>

                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center justify-center gap-2 rounded-2xl border border-rose-200 bg-rose-50/80 px-4 py-3 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 sm:text-sm dark:border-rose-900/60 dark:bg-rose-950/35 dark:text-rose-300 dark:hover:bg-rose-950/60">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    </div>

    {{-- =====================================================================
         BARIS BAWAH: RINGKASAN AKTIVITAS DAN TIPS KEAMANAN
    ====================================================================== --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

        {{-- Ringkasan aktivitas akun --}}
        <section class="rounded-3xl border border-purple-200/80 bg-white p-6 shadow-xs lg:col-span-7 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white font-heading">Ringkasan Aktivitas Akun</h3>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-100 bg-[#F8F6FC] p-4 dark:border-slate-800 dark:bg-[#11111B]">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        <span>Terakhir Login</span>
                    </div>
                    <p class="mt-2 text-xs font-bold text-slate-900 sm:text-sm dark:text-white">{{ $lastSeenStr }}</p>
                </div>

                <div class="rounded-2xl border border-slate-100 bg-[#F8F6FC] p-4 dark:border-slate-800 dark:bg-[#11111B]">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Status Akun</span>
                    </div>
                    <p class="mt-2 text-xs font-bold {{ $isActive ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} sm:text-sm">{{ $statusTeks }}</p>
                </div>

                <div class="rounded-2xl border border-slate-100 bg-[#F8F6FC] p-4 dark:border-slate-800 dark:bg-[#11111B]">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                        <span>Email Akun</span>
                    </div>
                    <p class="mt-2 text-xs font-bold {{ $emailVerified ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' }} sm:text-sm">
                        {{ $emailVerified ? 'Terverifikasi' : 'Belum terverifikasi' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Tips keamanan --}}
        <section class="flex items-center justify-between gap-4 rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE5FA]/85 via-purple-50 to-white p-6 shadow-xs lg:col-span-5 dark:border-purple-900/50 dark:from-[#1C1C2A] dark:via-[#1C1C2A] dark:to-purple-950/35">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-amber-100/90 px-3 py-1 text-[11px] font-bold text-amber-800 dark:bg-amber-950/70 dark:text-amber-300">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" />
                    </svg>
                    <span>Tips Keamanan</span>
                </div>

                <h3 class="mt-3 text-base font-bold text-slate-900 dark:text-white font-heading">Jaga akun pendampingan Anda</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-700 sm:text-sm dark:text-slate-300">
                    Gunakan kata sandi yang kuat, jangan bagikan akun kepada orang lain, dan selalu logout setelah selesai menggunakan sistem.
                </p>
            </div>

            <div class="hidden h-16 w-16 shrink-0 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-md sm:block dark:border-[#1C1C2A] dark:bg-purple-950/70">
                <img src="{{ $guruAvatar }}"
                     alt="Guru BK berjilbab"
                     class="h-full w-full object-cover object-top"
                     onerror="this.parentElement.style.display='none'">
            </div>
        </section>
    </div>

    {{-- Modal --}}
    <x-bk.edit-profil-modal
        :has-route="$hasProfileUpdateRoute"
        :nama="$displayName"
        :email="$emailAkun"
        :phone="$phoneNumber"
        :avatar="$guruAvatar" />

    <x-bk.ganti-password-modal :has-route="$hasPasswordRoute" />
</div>
@endsection
