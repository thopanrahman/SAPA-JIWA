<!DOCTYPE html>
<html lang="id" class="scroll-smooth" x-data="{ darkMode: false, sidebarOpen: false }"
      x-init="
          darkMode = localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
          if (darkMode) document.documentElement.classList.add('dark'); else document.documentElement.classList.remove('dark');
          $watch('darkMode', val => {
              localStorage.setItem('theme', val ? 'dark' : 'light');
              if (val) document.documentElement.classList.add('dark'); else document.documentElement.classList.remove('dark');
          });
      ">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SAPA JIWA')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8F6FC] font-sans text-slate-800 antialiased dark:bg-[#11111B] dark:text-slate-100 transition-colors duration-200">
    @php
        $user = auth()->user();
        $unreadNotifications = $user ? $user->notifications()->whereNull('read_at')->count() : 0;

        $guruAvatar = asset('assets/pages/profile/guru bk/gambar_guru.png');
        $studentAvatar = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
        $topbarAvatar = $user?->isCounselor()
            ? $guruAvatar
            : ($user?->isStudent() ? $studentAvatar : null);
    @endphp

    @if ($user && $user->isSystemAdmin())
        {{-- Layout Khusus Pengelola Sistem (Mockup 10.png & 12.png) --}}
        <div class="flex min-h-screen flex-col lg:flex-row">
            {{-- Mobile Backdrop --}}
            <div x-show="sidebarOpen" x-cloak
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden transition-opacity"></div>

            {{-- Sidebar Kiri Pengelola (Dark Navy/Slate #11111B / #1C1C2A) --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col justify-between border-r border-[#27273A] bg-[#11111B] text-slate-300 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 shrink-0">
                <div>
                    {{-- Logo Brand --}}
                    <div class="flex items-center justify-between border-b border-[#27273A] px-6 py-5">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7C3AED] shadow-md shadow-purple-900/40 text-white font-bold text-lg">
                                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                            </div>
                            <div>
                                <span class="font-heading text-lg font-bold tracking-tight text-white block">SAPA JIWA.</span>
                                <span class="text-xs text-purple-300 font-medium block -mt-1">Ruang Aman untukmu</span>
                            </div>
                        </a>
                        <button @click="sidebarOpen = false" class="text-slate-400 hover:text-white lg:hidden">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Navigasi Menu --}}
                    <nav class="space-y-1.5 px-4 py-5 text-sm font-medium">
                        {{-- Dashboard --}}
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-[#7C3AED] to-[#A855F7] text-white shadow-lg shadow-purple-600/30 font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        {{-- Manajemen Akun --}}
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Manajemen Akun</span>
                        </a>

                        {{-- Data Siswa (Roster) --}}
                        <a href="{{ route('admin.rosters.index') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.rosters.*') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                            </svg>
                            <span>Data Siswa (Roster)</span>
                        </a>

                        {{-- Data Kelas --}}
                        <a href="{{ route('admin.classes.index') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.classes.*') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span>Data Kelas</span>
                        </a>

                        {{-- Aktivitas Sistem (Audit Log) --}}
                        <a href="{{ route('admin.audit.index') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.audit.index') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Aktivitas Sistem</span>
                        </a>

                        {{-- Riwayat Hapus (Ledger) --}}
                        <a href="{{ route('admin.audit.ledger') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('admin.audit.ledger') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Catatan Penghapusan</span>
                        </a>

                        {{-- Profil Pengelola --}}
                        <a href="{{ route('profile.show') }}"
                           class="flex items-center gap-3 rounded-xl px-4 py-3 transition-colors {{ request()->routeIs('profile.*') ? 'bg-[#7C3AED] text-white font-semibold' : 'text-slate-300 hover:bg-[#1C1C2A] hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Profil Pengelola</span>
                        </a>
                    </nav>
                </div>

                {{-- Bagian Bawah Sidebar (User Pill & Logout) --}}
                <div class="border-t border-[#27273A] p-4 space-y-3">
                    <a href="{{ route('profile.show') }}"
                       class="flex items-center gap-3 rounded-xl bg-[#1C1C2A] p-3 text-left transition hover:bg-[#27273A] border border-[#2D2D3F]">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-white font-bold text-sm shadow">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                            <p class="text-xs text-purple-300">Pengelola Sistem</p>
                        </div>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#27273A] bg-transparent px-4 py-2.5 text-xs font-semibold text-rose-300 transition hover:bg-rose-950/30 hover:border-rose-900/50 hover:text-rose-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Kolom Konten Utama --}}
            <div class="flex flex-1 flex-col min-w-0">
                {{-- Topbar Pengelola --}}
                <header class="sticky top-0 z-30 border-b border-purple-100 bg-white/90 backdrop-blur-md dark:border-[#27273A] dark:bg-[#11111B]/90 transition-colors">
                    <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                        {{-- Tombol Hamburger Mobile --}}
                        <div class="flex items-center gap-3">
                            <button @click="sidebarOpen = true"
                                    class="rounded-lg p-2 text-slate-500 hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-400 dark:hover:bg-[#1C1C2A] lg:hidden">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </button>
                            <div>
                                <span class="font-heading text-base font-bold text-slate-900 dark:text-white">
                                    @yield('topbar_title', 'SAPA JIWA')
                                </span>
                            </div>
                        </div>

                        {{-- Aksi Topbar: Tanggal, Notifikasi, Theme Toggle, Avatar --}}
                        <div class="flex items-center gap-3 sm:gap-4">
                            {{-- Tanggal Aktual --}}
                            <div class="hidden sm:flex items-center gap-2 rounded-full border border-purple-100 bg-[#EDE5FA]/50 px-3.5 py-1.5 text-xs font-medium text-[#7C3AED] dark:border-purple-900/30 dark:bg-purple-950/30 dark:text-purple-300">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>{{ now()->translatedFormat('l, d M Y') }}</span>
                            </div>

                            {{-- Notifikasi --}}
                            <a href="{{ route('notifications.index') }}"
                               class="relative rounded-full p-2 text-slate-600 hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-300 dark:hover:bg-[#1C1C2A] transition"
                               title="Notifikasi">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                @if ($unreadNotifications > 0)
                                    <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white ring-2 ring-white dark:ring-[#11111B]">
                                        {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                                    </span>
                                @endif
                            </a>

                            {{-- Theme Toggle (Light / Dark) --}}
                            <button @click="darkMode = !darkMode"
                                    type="button"
                                    class="flex h-9 w-16 items-center rounded-full bg-slate-200 p-1 transition-colors dark:bg-[#1C1C2A] border border-slate-300 dark:border-[#2D2D3F]"
                                    :title="darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'">
                                <div class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-amber-500 shadow-md transition-transform dark:translate-x-7 dark:bg-[#7C3AED] dark:text-white">
                                    {{-- Sun Icon --}}
                                    <svg x-show="!darkMode" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                    </svg>
                                    {{-- Moon Icon --}}
                                    <svg x-show="darkMode" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                    </svg>
                                </div>
                            </button>

                            {{-- Avatar Profile link --}}
                            <a href="{{ route('profile.show') }}" class="flex items-center gap-2 rounded-full border border-purple-200 p-0.5 hover:ring-2 hover:ring-[#7C3AED] dark:border-purple-800 transition">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-white text-xs font-bold">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            </a>
                        </div>
                    </div>
                </header>

                {{-- Isi Konten Halaman --}}
                <main class="flex-1 px-4 py-8 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto">
                    {{-- Status Banner Sukses --}}
                    @if (session('status'))
                        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 p-4 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300 shadow-xs" role="status">
                            <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div class="font-medium">{{ session('status') }}</div>
                        </div>
                    @endif

                    {{-- Status Banner Error Validasi --}}
                    @if ($errors->any())
                        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300 shadow-xs" role="alert">
                            <div class="flex items-center gap-2 font-semibold">
                                <svg class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Perhatikan beberapa kesalahan berikut:</span>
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

                {{-- Footer Konsisten Pengelola (Mockup 10.png) --}}
                <footer class="mt-auto border-t border-[#27273A] bg-[#11111B] text-slate-400 px-6 py-6 text-xs">
                    <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#7C3AED] text-white">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                            </div>
                            <div>
                                <span class="font-heading font-bold text-white text-sm">SAPA JIWA.</span>
                                <span class="text-slate-400 block text-[11px]">Ruang Aman untukmu</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-slate-400">
                            <a href="{{ route('home') }}" class="hover:text-purple-300">Beranda</a>
                            <a href="{{ route('kenali-perasaan') }}" class="hover:text-purple-300">Kenali Perasaan</a>
                            <a href="{{ route('story') }}" class="hover:text-purple-300">Ruang Cerita</a>
                            <a href="{{ route('messages') }}" class="hover:text-purple-300">Pesan untuk Jiwa</a>
                            <a href="{{ route('bantuan') }}" class="hover:text-purple-300">Butuh Bantuan</a>
                            <a href="{{ route('tentang') }}" class="hover:text-purple-300">Tentang Kami</a>
                        </div>

                        <div class="text-center md:text-right text-[11px] text-slate-500">
                            <p class="font-medium text-slate-300">MTs Muhammadiyah 1 Samarinda</p>
                            <p>&copy; {{ date('Y') }} SAPA JIWA. Bersama, kita lebih kuat.</p>
                        </div>
                    </div>
                </footer>
            </div>
        </div>

    @else
        {{-- Layout Pengguna Lain (Guru BK & Siswa) --}}
        <div class="min-h-screen flex flex-col justify-between">
            <header class="relative border-b border-purple-100 bg-white/90 backdrop-blur-md dark:border-[#27273A] dark:bg-[#11111B]/90 transition-colors">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#7C3AED] text-white font-bold shadow">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-base font-bold font-heading tracking-tight text-slate-900 dark:text-white">SAPA JIWA</span>
                            <span class="ml-2 rounded-full bg-[#EDE5FA] px-2 py-0.5 text-xs font-semibold text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                                {{ $user?->isCounselor() ? 'Guru BK' : 'Siswa' }}
                            </span>
                        </div>
                    </a>

                    <nav class="hidden flex-wrap items-center gap-3 text-sm md:flex">
                        @if ($user?->isCounselor())
                            <a href="{{ route('counselor.dashboard') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Dashboard</a>
                            <a href="{{ route('counselor.complaints.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Keluhan</a>
                            <a href="{{ route('counselor.conversations.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Percakapan</a>
                            <a href="{{ route('counselor.students.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Siswa</a>
                            <a href="{{ route('counselor.announcements.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Pengumuman</a>
                            <a href="{{ route('counselor.motivations.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Motivasi</a>
                            <a href="{{ route('counselor.activation-codes.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Kode aktivasi</a>
                        @else
                            <a href="{{ route('student.dashboard') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Dashboard</a>
                            <a href="{{ route('student.complaints.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Keluhan saya</a>
                            <a href="{{ route('student.conversation.show') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Percakapan</a>
                            <a href="{{ route('student.announcements.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Pengumuman</a>
                            <a href="{{ route('student.motivations.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Motivasi</a>
                        @endif

                        <a href="{{ route('notifications.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200 flex items-center">
                            Notifikasi
                            @if ($unreadNotifications > 0)
                                <span class="ml-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                        <a href="{{ route('profile.show') }}" class="text-slate-600 hover:text-[#7C3AED] dark:text-slate-300">Profil</a>
                        <a href="{{ route('help') }}" class="text-slate-600 hover:text-[#7C3AED] dark:text-slate-300">Bantuan</a>

                        {{-- Theme Toggle --}}
                        <button @click="darkMode = !darkMode"
                                type="button"
                                class="flex h-8 w-14 items-center rounded-full bg-slate-200 p-1 dark:bg-[#1C1C2A] border border-slate-300 dark:border-[#2D2D3F]">
                            <div class="flex h-6 w-6 items-center justify-center rounded-full bg-white text-amber-500 shadow dark:translate-x-6 dark:bg-[#7C3AED] dark:text-white transition-transform">
                                <svg x-show="!darkMode" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <svg x-show="darkMode" x-cloak class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                            </div>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-purple-200 px-3 py-1.5 font-medium text-slate-700 transition hover:bg-purple-50 hover:text-[#7C3AED] dark:border-purple-800 dark:text-slate-300 dark:hover:bg-purple-950/40">
                                Keluar
                            </button>
                        </form>
                    </nav>

                    {{-- Aksi ringkas: percakapan, notifikasi, tema, profil, menu mobile --}}
                    <div class="flex items-center gap-1.5">
                        <a href="{{ $user?->isCounselor() ? route('counselor.conversations.index') : route('student.conversation.show') }}"
                           class="rounded-full p-2 text-slate-600 transition hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-300 dark:hover:bg-[#1C1C2A]"
                           title="Percakapan" aria-label="Percakapan">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8M8 14h5m-9 6l3.5-2.6a9 9 0 111.8 1.2L4 20z"/>
                            </svg>
                        </a>

                        <a href="{{ route('notifications.index') }}"
                           class="relative rounded-full p-2 text-slate-600 transition hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-300 dark:hover:bg-[#1C1C2A]"
                           title="Notifikasi" aria-label="Notifikasi">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if ($unreadNotifications > 0)
                                <span class="absolute right-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white ring-2 ring-white dark:ring-[#11111B]">
                                    {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                                </span>
                            @endif
                        </a>

                        <button @click="darkMode = !darkMode" type="button"
                                class="flex h-8 w-14 items-center rounded-full border border-slate-300 bg-slate-200 p-1 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]"
                                :title="darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
                                :aria-label="darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'">
                            <div class="flex h-6 w-6 items-center justify-center rounded-full bg-white text-amber-500 shadow transition-transform dark:translate-x-6 dark:bg-[#7C3AED] dark:text-white">
                                <svg x-show="!darkMode" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <svg x-show="darkMode" x-cloak class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                            </div>
                        </button>

                        <a href="{{ route('profile.show') }}"
                           class="flex items-center gap-2 rounded-full border border-purple-200 p-0.5 transition hover:ring-2 hover:ring-[#7C3AED] dark:border-purple-800"
                           title="Profil" aria-label="Profil">
                            @if ($topbarAvatar)
                                <span class="h-8 w-8 overflow-hidden rounded-full border border-[#EDE5FA] bg-[#EDE5FA] dark:border-purple-900/60 dark:bg-purple-950/70">
                                    <img src="{{ $topbarAvatar }}"
                                         alt="Foto profil {{ $user?->name ?? 'pengguna' }}"
                                         class="h-full w-full object-cover object-top">
                                </span>
                            @else
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-xs font-bold text-white">
                                    {{ strtoupper(substr($user?->name ?? 'S', 0, 1)) }}
                                </span>
                            @endif
                        </a>

                        <button @click="sidebarOpen = true" type="button"
                                class="rounded-full p-2 text-slate-600 transition hover:bg-purple-50 hover:text-[#7C3AED] dark:text-slate-300 dark:hover:bg-[#1C1C2A] md:hidden"
                                aria-label="Buka menu navigasi">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Menu navigasi mobile --}}
                <div x-show="sidebarOpen" x-cloak class="md:hidden">
                    <div class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs" @click="sidebarOpen = false"></div>
                    <div class="absolute inset-x-0 z-50 border-b border-purple-100 bg-white px-4 pb-5 pt-3 shadow-lg dark:border-[#27273A] dark:bg-[#1C1C2A]">
                        <div class="flex items-center justify-between">
                            <p class="font-heading text-sm font-bold text-slate-900 dark:text-white">Menu</p>
                            <button @click="sidebarOpen = false" type="button"
                                    class="rounded-full p-1.5 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-[#27273A]"
                                    aria-label="Tutup menu">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <nav class="mt-3 grid gap-1 text-sm">
                            @if ($user?->isCounselor())
                                <a href="{{ route('counselor.dashboard') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Dashboard</a>
                                <a href="{{ route('counselor.conversations.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Percakapan</a>
                                <a href="{{ route('counselor.complaints.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Keluhan</a>
                                <a href="{{ route('counselor.students.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Siswa</a>
                                <a href="{{ route('counselor.announcements.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Pengumuman</a>
                                <a href="{{ route('counselor.motivations.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Motivasi</a>
                                <a href="{{ route('counselor.activation-codes.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Kode aktivasi</a>
                                <a href="{{ route('counselor.reports.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Laporan</a>
                            @else
                                <a href="{{ route('student.dashboard') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Dashboard</a>
                                <a href="{{ route('student.conversation.show') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Ruang chat</a>
                                <a href="{{ route('student.complaints.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Keluhan saya</a>
                                <a href="{{ route('student.announcements.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Pengumuman</a>
                                <a href="{{ route('student.motivations.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Motivasi</a>
                            @endif
                            <a href="{{ route('notifications.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Notifikasi{{ $unreadNotifications > 0 ? ' ('.$unreadNotifications.')' : '' }}</a>
                            <a href="{{ route('profile.show') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Profil</a>
                            <a href="{{ route('help') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Bantuan</a>
                            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                                @csrf
                                <button type="submit" class="w-full rounded-xl border border-purple-200 px-3 py-2 font-medium text-slate-700 dark:border-purple-800 dark:text-slate-300">
                                    Keluar
                                </button>
                            </form>
                        </nav>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-5xl px-4 py-8 flex-1 w-full">
                @if (session('status'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300" role="alert">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="mx-auto max-w-5xl px-4 pb-10 pt-4 text-xs text-slate-400 text-center">
                SAPA JIWA — MTs Muhammadiyah 1 Samarinda. Bukan layanan darurat; dalam keadaan mendesak temui orang dewasa
                tepercaya atau petugas sekolah.
            </footer>
        </div>
    @endif

    @stack('scripts')
</body>
</html>