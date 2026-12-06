<!DOCTYPE html>
<html lang="id" class="scroll-smooth"
      x-data="appShell"
      @keydown.escape.window="handleEscape"
      @close-admin-profile.window="closeAdminProfile">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SAPA JIWA')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <script src="{{ asset('assets/js/theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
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
        @php
            $adminNavBase = 'group flex min-h-[42px] items-center gap-3 rounded-xl px-3.5 py-2 text-[13px] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400';
            $adminNavIdle = 'text-slate-300 hover:bg-white/[0.06] hover:text-white';
            $adminNavActive = 'bg-[#7C3AED] text-white shadow-xs';
            $adminInitial = strtoupper(substr(trim($user->name), 0, 1));
            \Carbon\Carbon::setLocale('id');
            $adminDate = now()->translatedFormat('D, d M Y');
        @endphp

        {{-- Shell Operasional Pengelola Sistem SAPA JIWA --}}
        <div class="flex min-h-screen">
            {{-- Backdrop Mobile --}}
            <div x-show="adminMobileSidebarOpen"
                 x-cloak
                 @click="closeAdminMobileSidebar"
                 class="fixed inset-0 z-40 bg-slate-950/65 backdrop-blur-xs lg:hidden"
                 aria-hidden="true"></div>

            {{-- Sidebar Navigasi Utama Pengelola Sistem --}}
            <aside id="admin-sidebar"
                   aria-label="Navigasi Pengelola Sistem"
                   class="fixed inset-y-0 left-0 z-50 flex shrink-0 flex-col justify-between overflow-hidden border-r border-white/10 bg-[#14121F] text-slate-200 transition-all duration-200 ease-in-out lg:sticky lg:top-0 lg:h-screen print:hidden"
                   :class="adminAsideClass">
                <div class="flex h-full min-h-0 w-[272px] flex-col justify-between">
                    <div class="flex min-h-0 flex-1 flex-col">
                        {{-- Identitas Panel --}}
                        <div class="flex shrink-0 items-center justify-between gap-2 border-b border-white/10 px-5 py-4">
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex min-w-0 items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7C3AED]/25 p-1.5 ring-1 ring-purple-400/30">
                                    <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}"
                                         alt="Logo SAPA JIWA"
                                         class="h-full w-full object-contain"
                                         data-img-fallback-sibling="block">
                                    <svg class="sapa-initially-hidden h-5 w-5 text-purple-300" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <span class="font-heading block truncate text-base font-bold tracking-tight text-white">SAPA JIWA</span>
                                    <span class="block truncate text-[11px] font-medium text-purple-300">Panel Pengelola Sistem</span>
                                </div>
                            </a>
                            <button type="button"
                                    @click="closeAdminSidebar"
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400"
                                    title="Tutup navigasi"
                                    aria-label="Tutup navigasi">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Navigasi Terkelompok --}}
                        <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto px-4 py-4" aria-label="Menu utama Pengelola Sistem">
                            {{-- Grup 1: Utama --}}
                            <div>
                                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Utama</p>
                                <div class="space-y-1">
                                    <a href="{{ route('admin.dashboard') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.dashboard') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                        </svg>
                                        <span class="truncate">Ringkasan Sistem</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Grup 2: Administrasi & Data Induk --}}
                            <div>
                                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Administrasi &amp; Data</p>
                                <div class="space-y-1">
                                    <a href="{{ route('admin.users.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.users.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                        </svg>
                                        <span class="truncate">Manajemen Pengguna</span>
                                    </a>

                                    <a href="{{ route('admin.classes.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.classes.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.classes.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                        </svg>
                                        <span class="truncate">Manajemen Kelas</span>
                                    </a>

                                    <a href="{{ route('admin.rosters.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.rosters.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.rosters.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                                        </svg>
                                        <span class="truncate">Roster Siswa</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Grup 3: Audit & Pemeliharaan --}}
                            <div>
                                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Audit &amp; Pemeliharaan</p>
                                <div class="space-y-1">
                                    <a href="{{ route('admin.audit.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.audit.index') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.audit.index')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                        </svg>
                                        <span class="truncate">Audit Log</span>
                                    </a>

                                    <a href="{{ route('admin.audit.ledger') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.audit.ledger') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.audit.ledger')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span class="truncate">Deletion Ledger</span>
                                    </a>

                                    <a href="{{ route('admin.backup.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.backup.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.backup.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                                        </svg>
                                        <span class="truncate">Backup &amp; Pemulihan</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Grup 4: Sistem & Akun --}}
                            <div>
                                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Sistem &amp; Akun</p>
                                <div class="space-y-1">
                                    <a href="{{ route('admin.settings.index') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.settings.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span class="truncate">Pengaturan Sistem</span>
                                    </a>

                                    <a href="{{ route('admin.alerts.index') }}"
                                       x-data="adminAlertNavBadge"
                                       data-initial-count="{{ (int) ($adminAlertUnreadCount ?? 0) }}"
                                       @admin-alerts-updated.window="handleUpdate"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('admin.alerts.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('admin.alerts.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <span class="flex-1 truncate">Notifikasi Kendala</span>
                                        <span x-show="hasUnread"
                                              x-text="badgeText"
                                              @if ((int) ($adminAlertUnreadCount ?? 0) === 0) x-cloak @endif
                                              class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">
                                            {{ ($adminAlertUnreadCount ?? 0) > 99 ? '99+' : ($adminAlertUnreadCount ?? 0) }}
                                        </span>
                                    </a>

                                    <a href="{{ route('profile.show') }}"
                                       class="{{ $adminNavBase }} {{ request()->routeIs('profile.*') ? $adminNavActive : $adminNavIdle }}"
                                       @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        <span class="truncate">Profil Pengelola</span>
                                    </a>
                                </div>
                            </div>
                        </nav>
                    </div>

                    {{-- Identitas Pengelola & Logout di Bawah Sidebar --}}
                    <div class="shrink-0 space-y-2.5 border-t border-white/10 p-4">
                        <a href="{{ route('profile.show') }}"
                           class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-2.5 transition hover:border-purple-400/40 hover:bg-white/[0.07] focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7C3AED] text-xs font-bold text-white">
                                {{ $adminInitial }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-white">{{ $user->name }}</p>
                                <p class="truncate text-[11px] text-purple-300">Pengelola Sistem</p>
                            </div>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2 text-xs font-semibold text-rose-300 transition hover:border-rose-500/40 hover:bg-rose-950/40 hover:text-rose-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Kolom Konten Utama --}}
            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Topbar Operasional --}}
                <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-sm dark:border-[#27273A] dark:bg-[#14121F]/95 print:hidden">
                    <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button"
                                    @click="toggleAdminSidebar"
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]"
                                    :title="adminSidebarToggleTitle"
                                    aria-label="Buka atau tutup navigasi samping">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </button>

                            <div class="min-w-0">
                                <p class="font-heading truncate text-sm font-bold text-slate-900 sm:text-base dark:text-white">
                                    @yield('topbar_title', 'Ringkasan Sistem')
                                </p>
                                <p class="hidden truncate text-[11px] text-slate-500 sm:block dark:text-slate-400">
                                    MTs Muhammadiyah 1 Samarinda
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            {{-- Tanggal Sistem --}}
                            <div class="hidden items-center gap-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600 md:inline-flex dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300">
                                <svg class="h-3.5 w-3.5 text-[#7138D3] dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>{{ $adminDate }}</span>
                            </div>

                            {{-- Lonceng Notifikasi Kendala Realtime --}}
                            <div class="relative"
                                 x-data="adminAlertsBell"
                                 data-initial-alerts="{{ json_encode($adminRecentAlerts ?? []) }}"
                                 data-initial-unread="{{ (int) ($adminAlertUnreadCount ?? 0) }}"
                                 @keydown.escape.window="close">
                                <button type="button"
                                        @click="toggleOpen"
                                        :aria-expanded="openExpanded"
                                        aria-haspopup="dialog"
                                        class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300 dark:hover:bg-[#27273A]"
                                        title="Notifikasi Kendala Sistem"
                                        aria-label="Notifikasi Kendala Sistem">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                    </svg>
                                    <span x-show="hasUnread"
                                          x-text="badgeText"
                                          @if ((int) ($adminAlertUnreadCount ?? 0) === 0) x-cloak @endif
                                          class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-[#14121F]">
                                        {{ ($adminAlertUnreadCount ?? 0) > 99 ? '99+' : ($adminAlertUnreadCount ?? 0) }}
                                    </span>
                                </button>

                                {{-- Dropdown Ringkasan Notifikasi Kendala --}}
                                <div x-show="open"
                                     x-cloak
                                     @click.away="close"
                                     role="dialog"
                                     aria-label="Ringkasan Notifikasi Kendala"
                                     class="absolute right-0 mt-2 w-[340px] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-[#27273A]">
                                        <div>
                                            <p class="font-heading text-xs font-bold text-slate-900 dark:text-white">Notifikasi Kendala</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                <span x-text="unreadCount"></span> belum dibaca
                                            </p>
                                        </div>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                              :class="statusPillClass">
                                            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass"></span>
                                            <span x-text="statusText"></span>
                                        </span>
                                    </div>

                                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto dark:divide-[#27273A]">
                                        <template x-if="isEmpty">
                                            <div class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                                Belum ada kendala yang tercatat.
                                            </div>
                                        </template>
                                        <template x-for="item in alerts" :key="item.id">
                                            <a :href="item.detail_url"
                                               class="block px-4 py-3 transition hover:bg-slate-50 dark:hover:bg-[#252538]/70"
                                               :class="itemRowClass(item)">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                                              :class="severityBadgeClass(item.severity)"
                                                              x-text="item.severity_label"></span>
                                                        <span class="font-mono text-[10px] font-semibold text-slate-500 dark:text-slate-400"
                                                              x-text="item.reference_code"></span>
                                                    </div>
                                                    <span class="text-[10px] text-slate-400" x-text="item.last_occurred_at"></span>
                                                </div>
                                                <p class="mt-1 line-clamp-2 text-xs font-semibold text-slate-900 dark:text-white" x-text="item.title"></p>
                                                <div class="mt-1 flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                                                    <span class="truncate" x-text="itemSubtitle(item)"></span>
                                                    <span x-show="hasMultipleOccurrences(item)"
                                                          class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-[#27273A] dark:text-slate-200"
                                                          x-text="itemOccurrenceText(item)"></span>
                                                </div>
                                            </a>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-4 py-2.5 dark:border-[#27273A] dark:bg-[#14121F]">
                                        <a href="{{ route('admin.alerts.index') }}"
                                           class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                                            Buka Pusat Notifikasi Kendala
                                        </a>
                                        @if ((int) ($adminAlertUnreadCount ?? 0) > 0)
                                            <form method="POST" action="{{ route('admin.alerts.read-all') }}">
                                                @csrf
                                                <button type="submit" class="text-[11px] font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                                                    Tandai semua dibaca
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                {{-- Toast Popup Realtime Non-Intrusif --}}
                                <div x-show="hasToast"
                                     x-cloak
                                     x-transition
                                     role="alert"
                                     class="fixed right-4 bottom-4 z-50 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xl dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                                    <template x-if="hasToast">
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="h-2 w-2 rounded-full" :class="toastDotClass"></span>
                                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                                          :class="toastBadgeClass"
                                                          x-text="toast.severity_label"></span>
                                                    <span class="font-mono text-[10px] text-slate-500 dark:text-slate-400" x-text="toast.reference_code"></span>
                                                </div>
                                                <button type="button"
                                                        @click="dismissToast"
                                                        class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-[#27273A] dark:hover:text-slate-200"
                                                        aria-label="Tutup pemberitahuan">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <p class="mt-1.5 text-xs font-bold text-slate-900 dark:text-white" x-text="toast.title"></p>
                                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400" x-text="toastSubtitle"></p>
                                            <div class="mt-2.5 flex items-center justify-end">
                                                <a :href="toast.detail_url"
                                                   class="rounded-lg bg-[#7138D3] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#5B21B6]">
                                                    Periksa Detail
                                                </a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Toggle Tema Terang / Gelap --}}
                            <button type="button"
                                    @click="toggleTheme"
                                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-amber-300 dark:hover:bg-[#27273A]"
                                    :title="themeToggleLabel"
                                    :aria-label="themeToggleLabel">
                                <svg x-show="darkMode" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <svg x-show="!darkMode" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                            </button>

                            {{-- Dropdown Identitas Pengelola --}}
                            <div class="relative">
                                <button type="button"
                                        @click="toggleAdminProfile"
                                        :aria-expanded="adminProfileExpanded"
                                        aria-haspopup="menu"
                                        aria-label="Menu akun Pengelola Sistem"
                                        class="flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white py-1 pr-2.5 pl-1.5 transition hover:border-purple-300 hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:hover:bg-[#27273A]">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#7138D3] text-xs font-bold text-white">
                                        {{ $adminInitial }}
                                    </span>
                                    <span class="hidden max-w-[130px] truncate text-xs font-semibold text-slate-700 sm:inline dark:text-slate-200">
                                        {{ $user->name }}
                                    </span>
                                    <svg class="h-4 w-4 text-slate-400 transition-transform"
                                         :class="adminProfileArrowClass"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <div x-show="adminProfileOpen"
                                     x-cloak
                                     @click.away="closeAdminProfile"
                                     role="menu"
                                     class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                                    <div class="border-b border-slate-100 px-3 py-2.5 dark:border-[#27273A]">
                                        <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ $user->name }}</p>
                                        <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                                        <span class="mt-1.5 inline-flex rounded-md bg-[#EDE5FA] px-2 py-0.5 text-[10px] font-semibold text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200">
                                            Pengelola Sistem
                                        </span>
                                    </div>
                                    <div class="py-1">
                                        <a href="{{ route('profile.show') }}"
                                           role="menuitem"
                                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-[#7138D3] dark:text-slate-200 dark:hover:bg-[#27273A]">
                                            <span>Profil Pengelola</span>
                                        </a>
                                        <a href="{{ route('password.change.edit') }}"
                                           role="menuitem"
                                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-[#7138D3] dark:text-slate-200 dark:hover:bg-[#27273A]">
                                            <span>Ganti Password</span>
                                        </a>
                                        <a href="{{ route('admin.audit.index') }}"
                                           role="menuitem"
                                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-[#7138D3] dark:text-slate-200 dark:hover:bg-[#27273A]">
                                            <span>Buka Audit Log</span>
                                        </a>
                                    </div>
                                    <div class="border-t border-slate-100 pt-1 dark:border-[#27273A]">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit"
                                                    role="menuitem"
                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/40">
                                                <span>Keluar dari Sesi</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Konten Halaman --}}
                <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    {{-- Flash Sukses --}}
                    @if (session('status'))
                        <div x-data="dismissible"
                             x-show="open"
                             class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                             role="status">
                            <div class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="font-medium">{{ session('status') }}</span>
                            </div>
                            <button type="button"
                                    @click="dismiss"
                                    class="rounded-md p-1 text-emerald-700 hover:bg-emerald-100 dark:text-emerald-300 dark:hover:bg-emerald-900/50"
                                    aria-label="Tutup pemberitahuan">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endif

                    {{-- Flash Error Validasi --}}
                    @if ($errors->any())
                        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200" role="alert">
                            <div class="flex items-center gap-2 font-semibold">
                                <svg class="h-4 w-4 shrink-0 text-rose-700 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Terdapat kesalahan yang perlu diperiksa:</span>
                            </div>
                            <ul class="mt-2 list-disc space-y-1 pl-6 text-xs sm:text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>

                {{-- Footer Operasional Ringkas --}}
                <footer class="mt-auto border-t border-slate-200/80 bg-white px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-400 print:hidden">
                    <div class="mx-auto flex max-w-[1440px] flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
                        <p class="font-medium text-slate-600 dark:text-slate-300">
                            SAPA JIWA: Panel Pengelola Sistem, MTs Muhammadiyah 1 Samarinda
                        </p>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                            <a href="{{ route('admin.alerts.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Notifikasi Kendala</a>
                            <a href="{{ route('admin.audit.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Audit Log</a>
                            <a href="{{ route('admin.backup.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Backup &amp; Pemulihan</a>
                            <a href="{{ route('admin.settings.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Konfigurasi Sistem</a>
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
                            <a href="{{ route('dashboard') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Dashboard</a>
                            <a href="{{ route('student.complaints.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Keluhan saya</a>
                            <a href="{{ route('student.conversation.show') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Percakapan</a>
                            <a href="{{ route('student.announcements.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200">Pengumuman</a>
                        @endif

                        <a href="{{ route('notifications.index') }}" class="font-medium text-slate-700 hover:text-[#7C3AED] dark:text-slate-200 flex items-center">
                            Notifikasi
                            @if ($unreadNotifications > 0)
                                <span class="ml-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                        <a href="{{ route('profile.show') }}" class="text-slate-600 hover:text-[#7C3AED] dark:text-slate-300">Profil</a>
                        @if (! $user?->isCounselor() && ! $user?->isStudent())
                            <a href="{{ route('help') }}" class="text-slate-600 hover:text-[#7C3AED] dark:text-slate-300">Bantuan</a>
                        @endif

                        {{-- Theme Toggle --}}
                        <button @click="toggleTheme"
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

                        <button @click="toggleTheme" type="button"
                                class="flex h-8 w-14 items-center rounded-full border border-slate-300 bg-slate-200 p-1 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]"
                                :title="themeToggleLabel"
                                :aria-label="themeToggleLabel">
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

                        <button @click="openMobileNav" type="button"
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
                    <div class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs" @click="closeMobileNav"></div>
                    <div class="absolute inset-x-0 z-50 border-b border-purple-100 bg-white px-4 pb-5 pt-3 shadow-lg dark:border-[#27273A] dark:bg-[#1C1C2A]">
                        <div class="flex items-center justify-between">
                            <p class="font-heading text-sm font-bold text-slate-900 dark:text-white">Menu</p>
                            <button @click="closeMobileNav" type="button"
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
                                <a href="{{ route('dashboard') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Dashboard</a>
                                <a href="{{ route('student.conversation.show') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Ruang chat</a>
                                <a href="{{ route('student.complaints.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Keluhan saya</a>
                                <a href="{{ route('student.announcements.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Pengumuman</a>
                            @endif
                            <a href="{{ route('notifications.index') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Notifikasi{{ $unreadNotifications > 0 ? ' ('.$unreadNotifications.')' : '' }}</a>
                            <a href="{{ route('profile.show') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Profil</a>
                            @if (! $user?->isCounselor() && ! $user?->isStudent())
                                <a href="{{ route('help') }}" class="rounded-xl px-3 py-2 font-medium text-slate-700 hover:bg-purple-50 dark:text-slate-200 dark:hover:bg-[#27273A]">Bantuan</a>
                            @endif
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