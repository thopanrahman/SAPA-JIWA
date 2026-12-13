<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="bkShell"
      @resize.window="handleResize"
      @keydown.escape.window="handleEscape"
      :class="rootClass">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard Guru BK — SAPA JIWA MTs Muhammadiyah 1 Samarinda')</title>

    {{-- Dark mode instant anti-flicker script --}}
    <script src="{{ asset('assets/js/theme-init.js') }}"></script>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#F7F4FC] text-slate-800 antialiased transition-colors duration-300 dark:bg-[#11111B] dark:text-slate-100">
@php
    $guru = Auth::user();
    $namaGuru = $guru->name ?? 'Guru BK';
    $roleLabel = 'Guru Bimbingan dan Konseling';
    $currentRoute = Route::currentRouteName();

    $unreadNotifCount = $guru ? $guru->notifications()->whereNull('read_at')->count() : 0;

    $routeDashboard = Route::has('counselor.dashboard') ? route('counselor.dashboard') : (Route::has('bk.dashboard') ? route('bk.dashboard') : (Route::has('dashboard') ? route('dashboard') : '#'));
    $routeKeluhan = Route::has('counselor.complaints.index') ? route('counselor.complaints.index') : '#semua-keluhan';
    $routePercakapan = Route::has('counselor.conversations.index') ? route('counselor.conversations.index') : (Route::has('bk.percakapan') ? route('bk.percakapan') : '#percakapan-siswa');
    $routeMendesak = Route::has('counselor.urgent.index')
        ? route('counselor.urgent.index')
        : (Route::has('counselor.complaints.index') ? route('counselor.complaints.index', ['urgent' => 1]) : '#pesan-mendesak');
    $routeSiswa = Route::has('counselor.students.index') ? route('counselor.students.index') : '#daftar-siswa';
    $routePengumuman = Route::has('counselor.announcements.index') ? route('counselor.announcements.index') : '#pengumuman';
    $routeMotivasi = Route::has('counselor.motivations.index') ? route('counselor.motivations.index') : '#pesan-motivasi';
    $routeKodeAktivasi = Route::has('counselor.activation-codes.index') ? route('counselor.activation-codes.index') : '#kode-aktivasi';
    $routeAktivitas = Route::has('counselor.reports.index') ? route('counselor.reports.index') : (Route::has('bk.aktivitas') ? route('bk.aktivitas') : '#aktivitas');
    $routeNotifikasi = Route::has('notifications.index') ? route('notifications.index') : '#notifikasi';
    $routeLaporkanKendala = Route::has('issue-reports.create') ? route('issue-reports.create') : url('/laporkan-kendala');
    $routeProfilBk = Route::has('profile.show') ? route('profile.show') : (Route::has('bk.profil') ? route('bk.profil') : (Route::has('profile.edit') ? route('profile.edit') : '#profil-bk'));

    $guruAvatar = asset('assets/pages/profile/guru bk/gambar_guru.png');

    \Carbon\Carbon::setLocale('id');
    $tanggalSekarang = \Carbon\Carbon::now()->translatedFormat('D, d M Y');

    $navBase = 'group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm font-semibold transition-all duration-200';
    $navIdle = 'text-slate-300 hover:bg-white/5 hover:text-white';
    $navActive = 'bg-gradient-to-r from-[#7C3AED] to-[#6D28D9] text-white shadow-lg shadow-purple-950/50';
@endphp

<div class="flex min-h-screen">

    {{-- Backdrop Mobile --}}
    <div x-show="mobileSidebarOpen"
         x-cloak
         @click="closeMobileSidebar"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden"></div>

    {{-- =====================================================================
         SIDEBAR GURU BK — mengikuti perilaku sidebar dashboard siswa
    ====================================================================== --}}
    <aside id="bk-sidebar"
           class="fixed inset-y-0 left-0 z-50 flex shrink-0 flex-col justify-between overflow-hidden bg-[#14121F] text-white shadow-2xl shadow-purple-950/20 transition-all duration-300 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:rounded-r-[2rem] print:hidden"
           :class="asideClass"
           @touchstart.passive="startSwipe($event)"
           @touchend.passive="endSwipe($event)"
           @touchcancel.passive="cancelSwipe"
           @click.capture="guardSwipeClick($event)">

        <div class="flex h-full min-h-0 w-[232px] flex-col justify-between">

            <div class="flex min-h-0 flex-1 flex-col">
                {{-- Logo & Tombol Tutup --}}
                <div class="flex shrink-0 items-center justify-between gap-2">
                    <a href="{{ $routeDashboard }}" class="flex min-w-0 items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#8B5CF6] to-[#6D28D9] p-1.5 shadow-lg shadow-purple-950/50 ring-1 ring-white/10">
                            <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}"
                                 alt="Logo SAPA JIWA"
                                 class="h-full w-full object-contain"
                                 data-img-fallback-sibling="block">
                            <svg class="sapa-initially-hidden h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block truncate text-lg font-extrabold tracking-tight text-white">SAPA JIWA.</span>
                            <p class="truncate text-[10px] text-purple-300/80">Ruang Aman Untukmu</p>
                        </div>
                    </a>

                    <button type="button"
                            @click="closeSidebar"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400"
                            title="Tutup menu sidebar"
                            aria-label="Tutup menu sidebar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <rect x="3" y="4.5" width="18" height="15" rx="2.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.75v14.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 9.25L13.75 12 16 14.75" />
                        </svg>
                    </button>
                </div>

                {{-- Navigasi Utama --}}
                <nav class="mt-6 min-h-0 flex-1 space-y-1 overflow-y-auto pr-1" aria-label="Menu Guru BK">
                    {{-- 1. Dashboard --}}
                    <a href="{{ $routeDashboard }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['bk.dashboard', 'counselor.dashboard', 'dashboard']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['bk.dashboard', 'counselor.dashboard', 'dashboard'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span class="truncate">Dashboard</span>
                    </a>

                    {{-- 2. Semua Keluhan --}}
                    <a href="{{ $routeKeluhan }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['counselor.complaints.index', 'counselor.complaints.show']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['counselor.complaints.index', 'counselor.complaints.show'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        <span class="truncate">Semua Keluhan</span>
                    </a>

                    {{-- 3. Percakapan Siswa --}}
                    <a href="{{ $routePercakapan }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['bk.percakapan', 'counselor.conversations.index', 'counselor.conversations.show']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['bk.percakapan', 'counselor.conversations.index', 'counselor.conversations.show'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                        </svg>
                        <span class="truncate">Percakapan Siswa</span>
                    </a>

                    {{-- 4. Pesan Mendesak --}}
                    <a href="{{ $routeMendesak }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['bk.pesan-mendesak', 'counselor.urgent.index']) ? 'bg-gradient-to-r from-rose-600 to-rose-700 text-white shadow-lg shadow-rose-950/40' : $navIdle }}"
                       @if (in_array($currentRoute, ['bk.pesan-mendesak', 'counselor.urgent.index'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0 {{ in_array($currentRoute, ['bk.pesan-mendesak', 'counselor.urgent.index']) ? 'text-white' : 'text-rose-400' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Pesan Mendesak</span>
                    </a>

                    {{-- 5. Daftar Siswa --}}
                    <a href="{{ $routeSiswa }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['counselor.students.index', 'counselor.students.show']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['counselor.students.index', 'counselor.students.show'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span class="truncate">Daftar Siswa</span>
                    </a>

                    {{-- 6. Pengumuman --}}
                    <a href="{{ $routePengumuman }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['counselor.announcements.index', 'counselor.announcements.create', 'counselor.announcements.edit']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['counselor.announcements.index', 'counselor.announcements.create', 'counselor.announcements.edit'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.388.07-.765.17-1.13.3-.28.1-.53.25-.75.44l-2.02 1.76a.75.75 0 01-1.24-.56V6.22a.75.75 0 011.24-.56l2.02 1.76c.22.19.47.34.75.44.365.13.742.23 1.13.3m0 7.68v-7.68m0 7.68c1.39-.24 2.72-.75 3.91-1.48a12.008 12.008 0 005.25-6.36.75.75 0 00-.7-.98h-8.46m0 8.82V7.02m0 8.82c0 2.21-1.79 4-4 4s-4-1.79-4-4" />
                        </svg>
                        <span class="truncate">Pengumuman</span>
                    </a>

                    {{-- 7. Pesan Motivasi --}}
                    <a href="{{ $routeMotivasi }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['counselor.motivations.index']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['counselor.motivations.index'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                        <span class="truncate">Pesan Motivasi</span>
                    </a>

                    {{-- 8. Kode Aktivasi --}}
                    <a href="{{ $routeKodeAktivasi }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['counselor.activation-codes.index', 'counselor.activation-codes.create', 'counselor.activation-codes.show']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['counselor.activation-codes.index', 'counselor.activation-codes.create', 'counselor.activation-codes.show'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                        </svg>
                        <span class="truncate">Kode Aktivasi</span>
                    </a>

                    {{-- 9. Aktivitas --}}
                    <a href="{{ $routeAktivitas }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['bk.aktivitas', 'counselor.reports.index', 'counselor.reports.student', 'counselor.reports.export']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['bk.aktivitas', 'counselor.reports.index', 'counselor.reports.student', 'counselor.reports.export'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span class="truncate">Aktivitas</span>
                    </a>

                    <div class="my-2.5 border-t border-white/10"></div>

                    {{-- 10. Notifikasi --}}
                    <a href="{{ $routeNotifikasi }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['notifications.index']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['notifications.index'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                        <span class="flex-1 truncate">Notifikasi</span>
                        @if ($unreadNotifCount > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">
                                {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </a>

                    {{-- 11. Laporkan Kendala --}}
                    <a href="{{ $routeLaporkanKendala }}"
                       class="{{ $navBase }} {{ request()->routeIs('issue-reports.*') ? $navActive : $navIdle }}"
                       @if (request()->routeIs('issue-reports.*')) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <span class="truncate">Laporkan Kendala</span>
                    </a>

                    {{-- 12. Profil Guru BK --}}
                    <a href="{{ $routeProfilBk }}"
                       class="{{ $navBase }} {{ in_array($currentRoute, ['bk.profil', 'profile.show', 'profile.edit']) ? $navActive : $navIdle }}"
                       @if (in_array($currentRoute, ['bk.profil', 'profile.show', 'profile.edit'])) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        <span class="truncate">Profil Guru BK</span>
                    </a>
                </nav>
            </div>

            {{-- Bagian Bawah: Keluar & Kartu Profil --}}
            <div class="shrink-0 pt-4">
                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold text-rose-400 transition-colors hover:bg-rose-500/10 hover:text-rose-300">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @endif

                <a href="{{ $routeProfilBk }}"
                   class="mt-3 flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.04] p-3 transition-colors hover:border-purple-500/40 hover:bg-white/[0.07]"
                   title="Lihat profil {{ $namaGuru }}">
                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white/20 bg-[#A855F7]/25">
                        <img src="{{ $guruAvatar }}"
                             alt="Foto profil {{ $namaGuru }}"
                             class="h-full w-full object-cover object-top"
                             data-img-fallback-parent-class="flex items-center justify-center"
                             data-img-fallback-parent-text="{{ strtoupper(substr($namaGuru, 0, 1)) }}">
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-white">{{ $namaGuru }}</p>
                        <p class="text-[10px] leading-tight text-purple-200/70">Guru Bimbingan<br>dan Konseling</p>
                    </div>
                </a>
            </div>
        </div>
    </aside>

    {{-- =====================================================================
         AREA KONTEN UTAMA & HEADER
    ====================================================================== --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- Header Utama --}}
        <header id="bk-header" class="sticky top-0 z-30 px-4 pt-4 sm:px-6 lg:px-8 print:hidden">
            <div class="mx-auto max-w-[1480px] rounded-[1.75rem] border border-purple-100/90 bg-white/90 px-4 py-3.5 shadow-sm shadow-purple-950/5 backdrop-blur-md sm:px-5 dark:border-slate-800/80 dark:bg-[#1C1C2A]/90">
                <div class="flex items-center justify-between gap-3">

                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        {{-- Logo pembuka sidebar saat tertutup; berubah menjadi ikon menu saat hover --}}
                        <button type="button"
                                @click="toggleSidebar"
                                x-show="showHeaderOpener"
                                x-cloak
                                class="group relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-700 shadow-2xs transition-all hover:border-purple-300 hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400 dark:border-slate-800 dark:bg-[#11111B] dark:text-slate-200 dark:hover:bg-purple-950/40"
                                :title="sidebarTitle"
                                :aria-label="sidebarTitle"
                                :aria-expanded="sidebarExpanded">
                            <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}"
                                 alt=""
                                 class="hidden h-8 w-8 object-contain transition-all duration-200 group-hover:scale-75 group-hover:opacity-0 group-focus-visible:scale-75 group-focus-visible:opacity-0 lg:block"
                                 aria-hidden="true">
                            <span class="flex items-center justify-center lg:hidden" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <rect x="3" y="4.5" width="18" height="15" rx="2.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.75v14.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 9.25L13.75 12 16 14.75" />
                                </svg>
                            </span>
                            <span class="absolute inset-0 hidden items-center justify-center opacity-0 transition-all duration-200 group-hover:opacity-100 group-focus-visible:opacity-100 lg:flex" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <rect x="3" y="4.5" width="18" height="15" rx="2.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.75v14.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 9.25L13.75 12 16 14.75" />
                                </svg>
                            </span>
                        </button>

                        @hasSection('header_custom')
                            @yield('header_custom')
                        @else
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <h1 class="truncate text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl dark:text-white font-heading">
                                        @yield('header_title', 'Dashboard Guru BK')
                                    </h1>
                                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7C3AED] text-white" title="Akun Terverifikasi">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                </div>
                                <p class="truncate text-[11px] text-slate-500 sm:text-xs dark:text-slate-400">
                                    @yield('header_subtitle', 'Selamat datang kembali! Mari hadir dan mendengarkan cerita para siswa.')
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Bagian Kanan: Tanggal, Notifikasi, Tema, Avatar --}}
                    <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                        <div class="hidden items-center gap-2 rounded-2xl bg-[#F7F4FC] px-3.5 py-2 text-[11px] font-semibold text-slate-600 lg:inline-flex dark:bg-[#11111B] dark:text-slate-300">
                            <svg class="h-4 w-4 text-[#7C3AED] dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                            <span>{{ $tanggalSekarang }}</span>
                        </div>

                        {{-- Notifikasi: langsung ke halaman daftar notifikasi --}}
                        <a href="{{ $routeNotifikasi }}"
                           class="relative flex h-10 w-10 items-center justify-center rounded-2xl border border-purple-100 bg-white text-slate-700 transition-colors hover:bg-purple-50 hover:text-[#7C3AED] dark:border-slate-800 dark:bg-[#11111B] dark:text-slate-200 dark:hover:bg-slate-800"
                           title="Notifikasi"
                           aria-label="Notifikasi">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            @if ($unreadNotifCount > 0)
                                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-[#1C1C2A]">
                                    {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                                </span>
                            @endif
                        </a>

                        {{-- Theme Toggle --}}
                        <button type="button"
                                @click="toggleTheme"
                                class="flex h-10 w-10 items-center justify-center rounded-2xl border border-purple-100 bg-white text-slate-700 transition-colors hover:bg-purple-50 dark:border-slate-800 dark:bg-[#11111B] dark:text-amber-300 dark:hover:bg-slate-800"
                                aria-label="Ganti tema terang atau gelap">
                            <svg x-show="darkMode" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            </svg>
                            <svg x-show="!darkMode" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                            </svg>
                        </button>

                        {{-- Avatar & Dropdown --}}
                        <div class="relative">
                            <button type="button"
                                    @click="toggleProfileDropdown"
                                    class="flex items-center gap-2 rounded-2xl border border-purple-100 bg-white py-1 pr-2.5 pl-1 transition-colors hover:bg-purple-50 dark:border-slate-800 dark:bg-[#11111B] dark:hover:bg-slate-800">
                                <div class="h-8 w-8 shrink-0 overflow-hidden rounded-full border border-[#EDE5FA] bg-[#EDE5FA] dark:border-purple-900/60 dark:bg-purple-950/70">
                                    <img src="{{ $guruAvatar }}"
                                         alt="Foto profil {{ $namaGuru }}"
                                         class="h-full w-full object-cover object-top"
                                         data-img-fallback-hide="parent">
                                </div>
                                <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div x-show="profileDropdownOpen"
                                 x-cloak
                                 @click.away="closeProfileDropdown"
                                 x-transition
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
            </div>
        </header>

        {{-- Konten Halaman --}}
        <main class="mx-auto w-full max-w-[1480px] flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8 print:max-w-none print:p-0">
            @if (session('status'))
                <div class="mb-5 flex items-start gap-3 rounded-2xl border border-purple-200 bg-purple-50/90 p-4 text-sm text-purple-900 shadow-xs dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200" role="status">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="font-medium">{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-sm text-rose-800 shadow-xs dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300" role="alert">
                    <div class="flex items-center gap-2 font-semibold">
                        <svg class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Mohon periksa beberapa kesalahan berikut:</span>
                    </div>
                    <ul class="mt-2 list-disc space-y-1 pl-6">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        {{-- Footer SAPA JIWA --}}
        <footer id="bk-footer" class="relative mt-6 overflow-hidden bg-[#11111B] text-white print:hidden">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-8 sm:h-10" aria-hidden="true">
                <svg class="h-full w-full" viewBox="0 0 1440 48" preserveAspectRatio="none">
                    <path class="fill-[#F7F4FC] dark:fill-[#11111B]" d="M0,0 L1440,0 L1440,16 C1200,46 960,2 720,18 C480,34 240,46 0,18 Z"></path>
                </svg>
            </div>

            <div class="relative mx-auto max-w-[1480px] px-6 pb-8 pt-12 sm:px-8">
                <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-600/25 p-1.5 ring-1 ring-purple-500/30">
                            <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="Logo SAPA JIWA" class="h-full w-full object-contain">
                        </div>
                        <div>
                            <p class="text-sm font-bold tracking-tight">SAPA JIWA.</p>
                            <p class="text-xs text-slate-400">Ruang Aman Untukmu</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-medium text-slate-300">
                        <a href="{{ $routeDashboard }}" class="transition-colors hover:text-[#C5F36A]">Dashboard</a>
                        <a href="{{ $routeKeluhan }}" class="transition-colors hover:text-[#C5F36A]">Semua Keluhan</a>
                        <a href="{{ $routePercakapan }}" class="transition-colors hover:text-[#C5F36A]">Percakapan Siswa</a>
                        <a href="{{ $routeSiswa }}" class="transition-colors hover:text-[#C5F36A]">Daftar Siswa</a>
                        <a href="{{ $routePengumuman }}" class="transition-colors hover:text-[#C5F36A]">Pengumuman</a>
                        <a href="{{ $routeKodeAktivasi }}" class="transition-colors hover:text-[#C5F36A]">Kode Aktivasi</a>
                    </div>

                    <div class="text-center text-xs text-slate-400 md:text-right">
                        <p class="font-semibold text-slate-200">MTs Muhammadiyah 1 Samarinda</p>
                        <p class="mt-0.5">&copy; {{ date('Y') }} SAPA JIWA. Hak cipta dilindungi.</p>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

{{-- Global Modals --}}
<x-profil.ganti-password-modal />
<x-profil.ubah-foto-modal />

@stack('scripts')
</body>
</html>
