<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          darkMode: localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches),
          toggleTheme() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
          },
          mobileSidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('bk_sidebar_collapsed') === 'true',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('bk_sidebar_collapsed', this.sidebarCollapsed);
          },
          profileDropdownOpen: false,
          notifOpen: false,
          openPasswordModal: false,
          openPhotoModal: false
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard Guru BK — SAPA JIWA MTs Muhammadiyah 1 Samarinda')</title>

    {{-- Fonts: Space Grotesk & Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        h1, h2, h3, h4, h5, h6, .font-heading {
            font-family: 'Space Grotesk', sans-serif;
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8F6FC] text-slate-800 antialiased transition-colors duration-300 dark:bg-[#11111B] dark:text-slate-100">
@php
    $guru = Auth::user();
    $namaGuru = $guru->name ?? 'Guru BK';
    $roleLabel = 'Guru Bimbingan dan Konseling';
    $currentRoute = Route::currentRouteName();

    $routeDashboard = Route::has('counselor.dashboard') ? route('counselor.dashboard') : (Route::has('bk.dashboard') ? route('bk.dashboard') : (Route::has('dashboard') ? route('dashboard') : '#'));
    $routePercakapan = Route::has('counselor.conversations.index') ? route('counselor.conversations.index') : (Route::has('bk.percakapan') ? route('bk.percakapan') : '#percakapan-siswa');
    $routeMendesak = Route::has('counselor.complaints.index') ? route('counselor.complaints.index') : (Route::has('bk.pesan-mendesak') ? route('bk.pesan-mendesak') : '#pesan-mendesak');
    $routeAktivitas = Route::has('counselor.reports.index') ? route('counselor.reports.index') : (Route::has('bk.aktivitas') ? route('bk.aktivitas') : '#aktivitas');
    $routeMotivasi = Route::has('counselor.motivations.index') ? route('counselor.motivations.index') : '#motivasi';
    $routeProfilBk = Route::has('profile.show') ? route('profile.show') : (Route::has('bk.profil') ? route('bk.profil') : (Route::has('profile.edit') ? route('profile.edit') : '#profil-bk'));

    $guruAvatar = asset('assets/pages/profile/guru bk/gambar_guru.png');

    $routeBeranda = Route::has('home') ? route('home') : '/';
    $routeKenali = Route::has('kenali-perasaan') ? route('kenali-perasaan') : (Route::has('public.feelings') ? route('public.feelings') : '#');
    $routeCerita = Route::has('ruang-cerita') ? route('ruang-cerita') : (Route::has('public.story') ? route('public.story') : '#');
    $routePesan = Route::has('pesan-untuk-jiwa') ? route('pesan-untuk-jiwa') : (Route::has('public.messages') ? route('public.messages') : '#');
    $routeBantuan = Route::has('butuh-bantuan') ? route('butuh-bantuan') : (Route::has('public.help') ? route('public.help') : '#');
    $routeTentang = Route::has('tentang-kami') ? route('tentang-kami') : (Route::has('public.about') ? route('public.about') : '#');

    \Carbon\Carbon::setLocale('id');
    $tanggalSekarang = \Carbon\Carbon::now()->translatedFormat('D, d M Y');
@endphp

<div class="flex min-h-screen">

    {{-- Backdrop Mobile --}}
    <div x-show="mobileSidebarOpen"
         @click="mobileSidebarOpen = false"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden"
         style="display: none;"></div>

    {{-- =====================================================================
         SIDEBAR GURU BK (Sticky di Desktop, Drawer di Mobile)
    ====================================================================== --}}
    <aside :class="[
               mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'
           ]"
           class="fixed inset-y-0 left-0 z-50 flex shrink-0 flex-col justify-between bg-[#11111B] px-4 py-6 text-white transition-all duration-300 lg:sticky lg:top-0 lg:h-screen border-r border-white/10 w-72">

        <div>
            {{-- Logo SAPA JIWA & Tombol Collapse --}}
            <div class="flex items-center justify-between px-1">
                <a href="{{ $routeDashboard }}" class="flex items-center gap-3 overflow-hidden">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#7C3AED] text-white shadow-md shadow-purple-600/30">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                    </div>
                    <div x-show="!sidebarCollapsed" x-transition class="min-w-0">
                        <span class="block truncate text-lg font-extrabold tracking-tight text-white">SAPA JIWA.</span>
                        <span class="block truncate text-[11px] font-medium text-purple-300/80">Ruang Aman Untukmu</span>
                    </div>
                </a>

                {{-- Tombol Tutup di Mobile --}}
                <button type="button"
                        @click="mobileSidebarOpen = false"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden"
                        aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                {{-- Tombol Toggle Collapse di Desktop --}}
                <button type="button"
                        @click="toggleSidebar()"
                        class="hidden rounded-xl p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:flex"
                        :title="sidebarCollapsed ? 'Perlebar Sidebar' : 'Ciutkan Sidebar'">
                    <svg class="h-4 w-4 transition-transform duration-300" :class="{ 'rotate-180': sidebarCollapsed }" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5" />
                    </svg>
                </button>
            </div>

            {{-- Navigasi Menu --}}
            <nav class="mt-8 space-y-1.5" aria-label="Menu Guru BK">
                {{-- 1. Dashboard --}}
                <a href="{{ $routeDashboard }}"
                   :title="sidebarCollapsed ? 'Dashboard' : ''"
                   class="flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-semibold transition-all {{ in_array($currentRoute, ['bk.dashboard', 'counselor.dashboard', 'dashboard']) ? 'bg-[#7C3AED] text-white shadow-md shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                </a>

                {{-- 2. Percakapan Siswa --}}
                <a href="{{ $routePercakapan }}"
                   :title="sidebarCollapsed ? 'Percakapan Siswa' : ''"
                   class="flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-medium transition-all {{ in_array($currentRoute, ['bk.percakapan', 'counselor.conversations.index', 'counselor.conversations.show']) ? 'bg-[#7C3AED] text-white shadow-md shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Percakapan Siswa</span>
                </a>

                {{-- 3. Pesan Mendesak --}}
                <a href="{{ $routeMendesak }}"
                   :title="sidebarCollapsed ? 'Pesan Mendesak' : ''"
                   class="flex items-center justify-between rounded-2xl px-3.5 py-3 text-sm font-medium transition-all {{ in_array($currentRoute, ['bk.pesan-mendesak', 'counselor.complaints.index', 'counselor.complaints.show']) ? 'bg-rose-600 text-white shadow-md shadow-rose-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg class="h-5 w-5 shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <span x-show="!sidebarCollapsed" class="truncate">Pesan Mendesak</span>
                    </span>
                </a>

                {{-- 4. Aktivitas --}}
                <a href="{{ $routeAktivitas }}"
                   :title="sidebarCollapsed ? 'Aktivitas' : ''"
                   class="flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-medium transition-all {{ in_array($currentRoute, ['bk.aktivitas', 'counselor.reports.index', 'counselor.reports.student', 'counselor.reports.export']) ? 'bg-[#7C3AED] text-white shadow-md shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Aktivitas</span>
                </a>

                {{-- 5. Pesan Motivasi --}}
                <a href="{{ $routeMotivasi }}"
                   :title="sidebarCollapsed ? 'Pesan Motivasi' : ''"
                   class="flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-medium transition-all {{ in_array($currentRoute, ['counselor.motivations.index', 'counselor.motivations.store', 'counselor.motivations.destroy']) ? 'bg-[#7C3AED] text-white shadow-md shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Pesan Motivasi</span>
                </a>

                {{-- 6. Profil Guru BK --}}
                <a href="{{ $routeProfilBk }}"
                   :title="sidebarCollapsed ? 'Profil Guru BK' : ''"
                   class="flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-medium transition-all {{ in_array($currentRoute, ['bk.profil', 'profile.show', 'profile.edit']) ? 'bg-[#7C3AED] text-white shadow-md shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Profil Guru BK</span>
                </a>
            </nav>
        </div>

        {{-- Bagian Bawah Sidebar: Keluar & Profil Guru BK --}}
        <div class="space-y-3 pt-6">
            @if (Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            :title="sidebarCollapsed ? 'Keluar' : ''"
                            class="flex w-full items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm font-medium text-rose-400 transition-colors hover:bg-rose-500/10 hover:text-rose-300">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span x-show="!sidebarCollapsed" class="truncate">Keluar</span>
                    </button>
                </form>
            @endif

            <a href="{{ $routeProfilBk }}"
               :title="sidebarCollapsed ? $namaGuru : ''"
               class="flex items-center gap-3 rounded-2xl border border-white/10 bg-[#1C1C2A] p-3 transition-colors hover:border-purple-500/40">
                <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full border-2 border-white/20 bg-[#A855F7]/25">
                    <img src="{{ $guruAvatar }}"
                         alt="Foto profil {{ $namaGuru }}"
                         class="h-full w-full object-cover object-top"
                         onerror="this.parentElement.classList.add('flex','items-center','justify-center'); this.parentElement.textContent='{{ strtoupper(substr($namaGuru, 0, 1)) }}';">
                </div>
                <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-white">{{ $namaGuru }}</p>
                    <p class="truncate text-[11px] text-purple-200/75">{{ $roleLabel }}</p>
                </div>
            </a>
        </div>
    </aside>

    {{-- =====================================================================
         AREA KONTEN UTAMA & HEADER
    ====================================================================== --}}
    <div class="flex min-w-0 flex-1 flex-col justify-between">
        <div>
            {{-- Header Utama --}}
            <header class="sticky top-0 z-30 border-b border-purple-200/60 bg-white/85 px-4 py-3.5 backdrop-blur-md sm:px-8 dark:border-slate-800/80 dark:bg-[#11111B]/85">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <button type="button"
                                @click="mobileSidebarOpen = true"
                                class="rounded-xl border border-slate-200 bg-white p-2 text-slate-700 hover:bg-slate-50 lg:hidden dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-200"
                                aria-label="Buka navigasi">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        @hasSection('header_custom')
                            @yield('header_custom')
                        @else
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white font-heading">
                                        @yield('header_title', 'Dashboard Guru BK')
                                    </h1>
                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#7C3AED] text-white" title="Akun Terverifikasi">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                    @yield('header_subtitle', 'Selamat datang kembali! Mari hadir dan mendengarkan cerita para siswa.')
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Bagian Kanan: Tanggal, Notifikasi, Theme Toggle, Profile Dropdown --}}
                    <div class="flex items-center gap-2.5 sm:gap-3">
                        <div class="hidden items-center gap-2 rounded-2xl border border-purple-200/70 bg-[#F8F6FC] px-3.5 py-2 text-xs font-semibold text-slate-700 md:inline-flex dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-300">
                            <svg class="h-4 w-4 text-[#7C3AED] dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                            <span>{{ $tanggalSekarang }}</span>
                        </div>

                        {{-- Notifikasi --}}
                        <div class="relative">
                            <button type="button"
                                    @click="notifOpen = !notifOpen; profileDropdownOpen = false"
                                    class="relative flex h-10 w-10 items-center justify-center rounded-2xl border border-purple-200/70 bg-white text-slate-700 transition-colors hover:bg-purple-50 dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-slate-800"
                                    aria-label="Notifikasi">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                </svg>
                                <span class="absolute top-2 right-2.5 h-2 w-2 rounded-full bg-rose-500"></span>
                            </button>

                            <div x-show="notifOpen"
                                 @click.away="notifOpen = false"
                                 x-transition
                                 style="display: none;"
                                 class="absolute right-0 mt-2 w-72 rounded-2xl border border-purple-200/80 bg-white p-4 shadow-xl dark:border-slate-800 dark:bg-[#1C1C2A]">
                                <p class="text-xs font-bold text-slate-900 dark:text-white">Ringkasan Notifikasi</p>
                                <p class="mt-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    Terdapat pesan baru dan pesan berprioritas mendesak yang menunggu perhatian.
                                </p>
                            </div>
                        </div>

                        {{-- Theme Toggle Light / Dark --}}
                        <button type="button"
                                @click="toggleTheme()"
                                class="flex h-10 w-10 items-center justify-center rounded-2xl border border-purple-200/70 bg-white text-slate-700 transition-colors hover:bg-purple-50 dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-amber-300 dark:hover:bg-slate-800"
                                aria-label="Ganti tema terang atau gelap">
                            <svg x-show="darkMode" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            </svg>
                            <svg x-show="!darkMode" style="display: none;" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                            </svg>
                        </button>

                        {{-- Avatar & Dropdown --}}
                        <div class="relative">
                            <button type="button"
                                    @click="profileDropdownOpen = !profileDropdownOpen; notifOpen = false"
                                    class="flex items-center gap-2 rounded-2xl border border-purple-200/70 bg-white py-1 pr-2.5 pl-1 transition-colors hover:bg-purple-50 dark:border-slate-800 dark:bg-[#1C1C2A] dark:hover:bg-slate-800">
                                <div class="h-8 w-8 shrink-0 overflow-hidden rounded-full border border-[#EDE5FA] bg-[#EDE5FA] dark:border-purple-900/60 dark:bg-purple-950/70">
                                    <img src="{{ $guruAvatar }}"
                                         alt="Foto profil {{ $namaGuru }}"
                                         class="h-full w-full object-cover object-top"
                                         onerror="this.parentElement.style.display='none';">
                                </div>
                                <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div x-show="profileDropdownOpen"
                                 @click.away="profileDropdownOpen = false"
                                 x-transition
                                 style="display: none;"
                                 class="absolute right-0 mt-2 w-52 rounded-2xl border border-purple-200/80 bg-white p-2 shadow-xl dark:border-slate-800 dark:bg-[#1C1C2A]">
                                <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
                                    <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ $namaGuru }}</p>
                                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $roleLabel }}</p>
                                </div>
                                <a href="{{ $routeProfilBk }}"
                                   class="mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <span>Profil Guru BK</span>
                                </a>
                                @if (Route::has('logout'))
                                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                        @csrf
                                        <button type="submit"
                                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40">
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Konten Halaman --}}
            <main class="mx-auto max-w-7xl px-4 py-6 sm:px-8 sm:py-8">
                @yield('content')
            </main>
        </div>

        {{-- Footer SAPA JIWA --}}
        <footer class="border-t border-purple-900/20 bg-[#11111B] px-6 py-8 text-white sm:px-10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 md:flex-row">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#7C3AED] text-white">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold tracking-tight">SAPA JIWA.</p>
                        <p class="text-xs text-slate-400">Ruang Aman Untukmu</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-5 text-xs font-medium text-slate-300">
                    <a href="{{ $routeBeranda }}" class="transition-colors hover:text-[#C5F36A]">Beranda</a>
                    <a href="{{ $routeKenali }}" class="transition-colors hover:text-[#C5F36A]">Kenali Perasaan</a>
                    <a href="{{ $routeCerita }}" class="transition-colors hover:text-[#C5F36A]">Ruang Cerita</a>
                    <a href="{{ $routePesan }}" class="transition-colors hover:text-[#C5F36A]">Pesan untuk Jiwa</a>
                    <a href="{{ $routeBantuan }}" class="transition-colors hover:text-[#C5F36A]">Butuh Bantuan</a>
                    <a href="{{ $routeTentang }}" class="transition-colors hover:text-[#C5F36A]">Tentang Kami</a>
                </div>

                <div class="text-center text-xs text-slate-400 md:text-right">
                    <p class="font-semibold text-slate-200">MTs Muhammadiyah 1 Samarinda</p>
                    <p class="mt-0.5">&copy; {{ date('Y') }} SAPA JIWA. Hak cipta dilindungi.</p>
                </div>
            </div>
        </footer>
    </div>
</div>

{{-- Global Modals --}}
<x-profil.ganti-password-modal />
<x-profil.ubah-foto-modal />

</body>
</html>
