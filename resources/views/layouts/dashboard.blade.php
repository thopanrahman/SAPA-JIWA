<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="studentShell"
      @resize.window="handleResize"
      @keydown.escape.window="handleEscape"
      :class="rootClass">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard — SAPA JIWA MTs Muhammadiyah 1 Samarinda')</title>

    {{-- Dark mode instant anti-flicker script --}}
    <script src="{{ asset('assets/js/theme-init.js') }}"></script>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#F8F6FC] text-slate-800 transition-colors duration-300 dark:bg-[#11111B] dark:text-slate-100 flex flex-col justify-between">

    @php
        $authUser = Auth::user();
        $studentName = $authUser?->roster?->student_name ?? $authUser?->name ?? 'Pengguna';
        $studentClassName = $authUser?->roster?->schoolClass?->class_name;
        $studentRoleLabel = $authUser?->roleLabel()
            ? ($studentClassName ? $authUser->roleLabel().' · Kelas '.$studentClassName : $authUser->roleLabel().' · SAPA JIWA')
            : 'SAPA JIWA';
        $studentInitial = strtoupper(substr(trim($studentName), 0, 1));
        $studentAvatar = $authUser ? $authUser->avatarUrl() : asset('assets/pages/profile/siswa/fiks/avatar siswa.png');

        $routeDashboard = route('dashboard');
        $routeKeluhan = Route::has('student.complaints.index') ? route('student.complaints.index') : url('/siswa/keluhan');
        $routePercakapan = Route::has('student.conversation.show') ? route('student.conversation.show') : url('/siswa/percakapan');
        $routePengumuman = Route::has('student.announcements.index') ? route('student.announcements.index') : url('/siswa/pengumuman');
        $routeLaporkanKendala = Route::has('issue-reports.create') ? route('issue-reports.create') : url('/laporkan-kendala');
        $routeNotifikasi = Route::has('notifications.index') ? route('notifications.index') : '#';
        $routeProfil = Route::has('profile.show') ? route('profile.show') : '#';

        $isDashboardActive = request()->routeIs('dashboard');
        $isKeluhanActive = request()->routeIs('student.complaints.*');
        $isPercakapanActive = request()->routeIs('student.conversation.*');
        $isPengumumanActive = request()->routeIs('student.announcements.*');
        $isLaporkanKendalaActive = request()->routeIs('issue-reports.*');
        $isNotifikasiActive = request()->routeIs('notifications.index');

        $unreadNotifications = $authUser ? $authUser->notifications()->whereNull('read_at')->count() : 0;
    @endphp

    <div class="flex min-h-screen">

        {{-- =================================================================
             SIDEBAR DESKTOP & MOBILE DRAWER (RESPONSIF & BISA TUTUP BUKA)
        ================================================================== --}}
        {{-- Backdrop Mobile --}}
        <div x-show="mobileSidebarOpen"
             x-cloak
             @click="closeMobileSidebar"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden">
        </div>

        <aside id="student-sidebar" class="fixed inset-y-0 left-0 z-50 flex shrink-0 flex-col justify-between bg-[#11111B] text-white transition-all duration-300 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto"
               :class="asideClass"
               @touchstart.passive="startSwipe($event)"
               @touchend.passive="endSwipe($event)"
               @touchcancel.passive="cancelSwipe"
               @click.capture="guardSwipeClick($event)">
               
               <div class="w-60 flex flex-col justify-between h-full">
                   <div>
                       {{-- Logo & Tombol Tutup Sidebar --}}
                       <div class="flex items-center justify-between">
                           <a href="{{ $routeDashboard }}" class="flex items-center gap-3">
                               <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-purple-600/25 p-1.5 shadow-md ring-1 ring-purple-500/30">
                                   <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}"
                                        alt="Logo SAPA JIWA"
                                        class="h-full w-full object-contain"
                                        data-img-fallback-sibling="block">
                                   <svg class="sapa-initially-hidden h-6 w-6 text-purple-400" fill="currentColor" viewBox="0 0 24 24">
                                       <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                   </svg>
                               </div>
                               <div>
                                   <span class="text-lg font-extrabold tracking-tight text-white block">SAPA JIWA.</span>
                                   <p class="text-[10px] text-purple-300/80">Ruang Aman Untukmu</p>
                               </div>
                           </a>
                           
                           {{-- Tombol Tutup Sidebar (bisa digunakan di desktop maupun mobile) --}}
                           <button type="button" @click="closeSidebar"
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

                       {{-- Navigasi Menu Utama --}}
                       <nav class="mt-8 space-y-2">
                           {{-- 1. Dashboard --}}
                           <a href="{{ $routeDashboard }}" 
                              class="flex items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold transition-all {{ $isDashboardActive ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                               </svg>
                               <span>Dashboard</span>
                           </a>

                           {{-- 2. Keluhan Saya --}}
                           <a href="{{ $routeKeluhan }}" 
                              class="flex items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold transition-all {{ $isKeluhanActive ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                               </svg>
                               <span>Keluhan Saya</span>
                           </a>

                           {{-- 3. Percakapan --}}
                           <a href="{{ $routePercakapan }}" 
                              class="flex items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold transition-all {{ $isPercakapanActive ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                               </svg>
                               <span>Percakapan</span>
                           </a>

                           {{-- 4. Pengumuman --}}
                           <a href="{{ $routePengumuman }}" 
                              class="flex items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold transition-all {{ $isPengumumanActive ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.388.07-.765.17-1.13.3-.28.1-.53.25-.75.44l-2.02 1.76a.75.75 0 01-1.24-.56V6.22a.75.75 0 011.24-.56l2.02 1.76c.22.19.47.34.75.44.365.13.742.23 1.13.3m0 7.68v-7.68m0 7.68c1.39-.24 2.72-.75 3.91-1.48a12.008 12.008 0 005.25-6.36.75.75 0 00-.7-.98h-8.46m0 8.82V7.02m0 8.82c0 2.21-1.79 4-4 4s-4-1.79-4-4" />
                               </svg>
                               <span>Pengumuman</span>
                           </a>

                           {{-- 5. Laporkan Kendala --}}
                           <a href="{{ $routeLaporkanKendala }}" 
                              class="flex items-center gap-3.5 rounded-2xl px-4 py-3 text-sm font-semibold transition-all {{ $isLaporkanKendalaActive ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                               </svg>
                               <span>Laporkan Kendala</span>
                           </a>

                           {{-- 6. Panduan Pengguna (Buka ulang interactive onboarding) --}}
                           <button type="button"
                                   data-open-onboarding
                                   @click="closeMobileSidebar"
                                   class="flex w-full items-center gap-3.5 rounded-2xl px-4 py-3 text-left text-sm font-semibold text-slate-300 transition-all hover:bg-white/5 hover:text-white">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                               </svg>
                               <span>Panduan Pengguna</span>
                           </button>

                           {{-- 7. Kembali ke Beranda (tanpa logout; sesi tetap aktif) --}}
                           <a href="{{ route('home') }}"
                              @click="closeMobileSidebar"
                              class="mt-2 flex items-center gap-3.5 rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3 text-sm font-semibold text-purple-200 transition-all hover:border-purple-400/40 hover:bg-purple-500/15 hover:text-white">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                               </svg>
                               <span>Kembali ke Beranda</span>
                           </a>
                       </nav>
                   </div>

                   {{-- Bagian Bawah Sidebar: Profil Siswa & Tombol Keluar --}}
                   <div class="space-y-4 pt-6">
                       <form method="POST" action="{{ route('logout') }}">
                           @csrf
                           <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-4 py-3 text-sm font-medium text-rose-400 transition-colors hover:bg-rose-500/10 hover:text-rose-300">
                               <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                   <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                               </svg>
                               <span>Keluar</span>
                           </button>
                       </form>

                       {{-- Ringkasan Identitas Akun di Sidebar --}}
                       <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-2xl bg-white/5 p-3.5 border border-white/10 transition-colors hover:bg-white/10 group" title="Lihat Profil Saya">
                           <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-purple-500/20 text-purple-300 font-bold ring-1 ring-purple-400/30 group-hover:ring-purple-400 transition-all">
                               <img src="{{ $studentAvatar }}"
                                    alt="{{ $studentName }}"
                                    class="h-full w-full object-cover object-top"
                                    data-img-fallback-sibling="flex">
                               <span class="sapa-initially-hidden h-full w-full items-center justify-center text-sm font-bold text-purple-300">
                                   {{ $studentInitial }}
                               </span>
                           </div>
                           <div class="overflow-hidden">
                               <p class="truncate text-sm font-bold text-white group-hover:text-purple-300 transition-colors">{{ $studentName }}</p>
                               <p class="truncate text-xs text-purple-300/80">MTs Muhammadiyah 1 Samarinda</p>
                           </div>
                       </a>
                   </div>
               </div>
        </aside>

        {{-- =================================================================
             KONTEN UTAMA & HEADER
        ================================================================== --}}
        <div class="flex flex-1 flex-col min-w-0">
            
            {{-- Header Atas Dashboard --}}
            <header class="sticky top-0 z-30 flex min-h-[4rem] items-center justify-between gap-2 border-b border-slate-200/80 bg-white/90 px-3 py-2.5 backdrop-blur-md sm:h-20 sm:gap-3 sm:px-6 lg:px-10 dark:border-slate-800/80 dark:bg-[#11111B]/90">
                <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                    {{-- Logo sebagai pembuka sidebar saat tertutup; berubah menjadi ikon menu saat hover --}}
                    <button type="button"
                            @click="toggleSidebar"
                            x-show="showHeaderOpener"
                            x-cloak
                            class="group relative flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-700 shadow-2xs transition-all hover:border-purple-300 hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400 sm:h-11 sm:w-11 sm:rounded-2xl dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-purple-950/40"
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

                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="truncate text-xs font-bold text-slate-900 sm:text-xl dark:text-white">
                                Halo, Selamat Datang! 👋
                            </h2>
                            <div class="hidden items-center gap-1 md:inline-flex">
                                <span class="max-w-[200px] truncate font-bold text-purple-700 dark:text-purple-300 text-sm sm:text-base">{{ $studentName }}</span>
                                <svg class="h-4 w-4 shrink-0 text-purple-600 dark:text-purple-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        <p class="hidden truncate text-xs text-slate-500 sm:block sm:text-sm dark:text-slate-400">
                            Senang melihatmu kembali. Jangan lupa, setiap perasaanmu berarti.
                        </p>
                    </div>
                </div>

                {{-- Bagian Kanan Header: Notifikasi, Tema & Dropdown Avatar Siswa --}}
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    {{-- Tombol Notifikasi --}}
                    <a href="{{ $routeNotifikasi }}"
                       class="relative flex h-9 w-9 items-center justify-center rounded-xl border shadow-2xs transition-colors sm:h-11 sm:w-11 sm:rounded-2xl {{ $isNotifikasiActive ? 'border-[#7C3AED] bg-purple-50 text-[#7C3AED] dark:border-purple-600 dark:bg-purple-950/60 dark:text-purple-300' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 hover:bg-purple-50 hover:text-purple-700 dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-300 dark:hover:bg-purple-950/40 dark:hover:text-purple-300' }}"
                       title="Notifikasi"
                       aria-label="Notifikasi"
                       @if ($isNotifikasiActive) aria-current="page" @endif>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                        @if ($unreadNotifications > 0)
                            <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-[#1C1C2A]">
                                {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                            </span>
                        @endif
                    </a>

                    {{-- Pengalih Tema Light / Dark Mode --}}
                    <button type="button"
                            @click="toggleTheme"
                            class="flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-2xs transition-colors hover:border-purple-300 hover:bg-purple-50 hover:text-purple-700 dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-yellow-400 dark:hover:bg-purple-950/40"
                            aria-label="Ganti Tema">
                        {{-- Ikon Matahari (Muncul saat Dark Mode) --}}
                        <svg x-show="darkMode" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                        {{-- Ikon Bulan (Muncul saat Light Mode) --}}
                        <svg x-show="!darkMode" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                    </button>

                    {{-- Avatar Siswa & Dropdown (seperti Guru BK) --}}
                    <div class="relative">
                        <button type="button"
                                @click="toggleProfileDropdown"
                                :aria-expanded="profileExpanded"
                                aria-haspopup="menu"
                                aria-label="Menu akun"
                                class="flex h-11 items-center gap-2 rounded-2xl border border-purple-100 bg-white py-1 pr-2.5 pl-1.5 shadow-2xs transition-colors hover:border-purple-300 hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400 dark:border-slate-800 dark:bg-[#1C1C2A] dark:hover:bg-slate-800">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full border border-[#EDE5FA] bg-[#EDE5FA] font-bold text-[#7C3AED] dark:border-purple-900/60 dark:bg-purple-950/70 dark:text-purple-300">
                                <img src="{{ $studentAvatar }}"
                                     alt="Foto profil {{ $studentName }}"
                                     class="h-full w-full object-cover object-top"
                                     data-img-fallback-sibling="flex">
                                <span class="sapa-initially-hidden h-full w-full items-center justify-center text-xs font-bold">
                                    {{ $studentInitial }}
                                </span>
                            </div>
                            <svg class="h-4 w-4 text-slate-500 transition-transform duration-200 dark:text-slate-400"
                                 :class="profileArrowClass"
                                 fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="profileDropdownOpen"
                             x-cloak
                             @click.away="closeProfileDropdown"
                             @keydown.escape.window="closeProfileDropdown"
                             x-transition
                             role="menu"
                             class="absolute right-0 mt-2 w-56 rounded-2xl border border-purple-200/80 bg-white p-2 shadow-xl dark:border-slate-800 dark:bg-[#1C1C2A]">
                            <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
                                <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ $studentName }}</p>
                                <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $studentRoleLabel }}</p>
                            </div>
                            <a href="{{ $routeProfil }}"
                               role="menuitem"
                               class="mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-purple-300">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                <span>Profil Saya</span>
                            </a>
                            <button type="button"
                                    role="menuitem"
                                    data-open-onboarding
                                    @click="closeProfileDropdown"
                                    class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-slate-700 transition-colors hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-purple-300">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                                </svg>
                                <span>Panduan Pengguna</span>
                            </button>
                            <a href="{{ route('home') }}"
                               role="menuitem"
                               class="mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-purple-300">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                </svg>
                                <span>Kembali ke Beranda</span>
                            </a>
                            @if (Route::has('logout'))
                                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button type="submit"
                                            role="menuitem"
                                            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40">
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                        </svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Content Slot --}}
            <main class="flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
                {{-- Banner Status Sukses / Notifikasi Flash --}}
                @if (session('status'))
                    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-purple-200 bg-purple-50/90 p-4 text-sm text-purple-900 shadow-xs dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200" role="status">
                        <svg class="h-5 w-5 shrink-0 text-purple-600 dark:text-purple-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="font-medium">{{ session('status') }}</div>
                    </div>
                @endif

                {{-- Banner Kesalahan Validasi --}}
                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-sm text-rose-800 shadow-xs dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300" role="alert">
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

            {{-- Footer Bawah Khas SAPA JIWA --}}
            <footer class="border-t border-slate-200/80 bg-[#11111B] py-10 text-white dark:border-slate-800/80">
                <div class="mx-auto max-w-7xl px-6 sm:px-10">
                    <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-600/30 p-1.5 text-white font-bold ring-1 ring-purple-500/30">
                                <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="Logo SAPA JIWA" class="h-full w-full object-contain">
                            </div>
                            <div>
                                <span class="font-bold tracking-tight text-white">SAPA JIWA.</span>
                                <p class="text-xs text-slate-400">Ruang Aman Untukmu</p>
                            </div>
                        </div>

                        {{-- Footer Nav: Menyesuaikan Menu Portal Siswa --}}
                        <div class="flex flex-wrap items-center justify-center gap-6 text-sm text-slate-300">
                            <a href="{{ $routeDashboard }}" class="transition hover:text-purple-400">Dashboard</a>
                            <a href="{{ $routeKeluhan }}" class="transition hover:text-purple-400">Keluhan Saya</a>
                            <a href="{{ $routePercakapan }}" class="transition hover:text-purple-400">Percakapan</a>
                            <a href="{{ $routePengumuman }}" class="transition hover:text-purple-400">Pengumuman</a>
                        </div>

                        <div class="text-center text-xs text-slate-400 md:text-right">
                            <p class="font-semibold text-slate-300">MTs Muhammadiyah 1 Samarinda</p>
                            <p class="mt-1">&copy; {{ date('Y') }} SAPA JIWA. Bersama, kita lebih kuat.</p>
                        </div>
                    </div>
                </div>
            </footer>

        </div>
    </div>

    <x-onboarding-modal :auto-open="$isDashboardActive" />

    @stack('scripts')
</body>
</html>
