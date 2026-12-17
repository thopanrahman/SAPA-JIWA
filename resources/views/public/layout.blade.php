<!DOCTYPE html>
<html lang="id" class="scroll-smooth" x-data="publicShell">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#faf7ff">
    <title>@yield('title', 'SAPA JIWA')</title>
    <meta name="description" content="@yield('description', 'SAPA JIWA - ruang aman untuk mengenali perasaan dan menuliskan cerita secara pribadi di MTs Muhammadiyah 1 Samarinda.')">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <script src="{{ asset('assets/js/theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="sapa-public-layout min-h-screen bg-[#faf7ff] font-sans text-[#241b3a] antialiased selection:bg-[#d9c5ff] selection:text-[#32156d] dark:bg-[#0F0E17] dark:text-[#EAE7F2] transition-colors duration-200">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:text-[#5424a8] focus:shadow-lg">Lompat ke konten</a>

    <header class="sticky top-0 z-40 border-b border-violet-200/70 bg-white/92 shadow-2xs backdrop-blur-xl transition-colors dark:border-purple-900/50 dark:bg-[#161224]/92">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-1.5 px-2.5 py-2.5 sm:gap-4 sm:px-6 sm:py-3 lg:px-10">
            <a href="{{ route('home') }}" class="group flex min-h-[44px] min-w-0 shrink items-center gap-1.5 sm:shrink-0 sm:gap-2.5" aria-label="SAPA JIWA — Beranda">
                <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" aria-hidden="true" class="h-8 w-8 shrink-0 object-contain transition-transform duration-300 group-hover:-rotate-6 sm:h-10 sm:w-10">
                <span class="truncate text-sm font-black leading-tight tracking-tight text-[#2b1b49] sm:text-[15px] dark:text-white">SAPA JIWA<span class="mt-0.5 hidden text-[11px] font-bold tracking-[.08em] text-[#7c5fb0] min-[420px]:block dark:text-purple-300">RUANG AMAN UNTUKMU</span></span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-extrabold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('home'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('home')])>Beranda</a>
                <a href="{{ route('kenali-perasaan') }}" @if (request()->routeIs('kenali-perasaan')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('kenali-perasaan'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('kenali-perasaan')])>Kenali Perasaan</a>
                <a href="{{ route('story') }}" @if (request()->routeIs('story')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('story'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('story')])>Ruang Cerita</a>
                <a href="{{ route('messages') }}" @if (request()->routeIs('messages')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('messages'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('messages')])>Kata Penyemangat</a>
                <a href="{{ route('bantuan') }}" @if (request()->routeIs('bantuan')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('bantuan'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('bantuan')])>Butuh Bantuan</a>
                <a href="{{ route('tentang') }}" @if (request()->routeIs('tentang')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-[13px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('tentang'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('tentang')])>Tentang Kami</a>
            </nav>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                {{-- Tombol Toggle Tema (Terang / Gelap) --}}
                <button @click="toggleTheme"
                        type="button"
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-violet-200/80 bg-white text-[#6030aa] shadow-xs transition hover:bg-violet-50 dark:border-purple-800/60 dark:bg-[#201833] dark:text-purple-300 dark:hover:bg-[#2A1F45]"
                        :title="themeTitle"
                        aria-label="Alihkan mode tema gelap/terang">
                    <svg x-show="!darkMode" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#7138d3] px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#5B21B6] sm:px-5 sm:text-[13px] dark:bg-purple-600 dark:hover:bg-purple-500">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#7138d3] px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#5B21B6] sm:px-5 sm:text-[13px] dark:bg-purple-600 dark:hover:bg-purple-500">Masuk</a>
                @endauth
                <div class="relative lg:hidden"
                     @click.outside="closeMobileMenu"
                     @keydown.escape.window="closeMobileMenu">
                    <button type="button"
                            @click="toggleMobileMenu"
                            :aria-expanded="mobileMenuExpanded"
                            aria-controls="public-mobile-nav"
                            aria-label="Buka menu navigasi"
                            class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-violet-200/80 bg-white text-[#6030aa] shadow-xs transition hover:bg-violet-50 dark:border-purple-800/60 dark:bg-[#201833] dark:text-purple-300">
                        <svg x-show="!mobileMenuOpen" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg x-show="mobileMenuOpen" x-cloak viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <nav id="public-mobile-nav"
                         x-show="mobileMenuOpen"
                         x-cloak
                         x-transition
                         aria-label="Navigasi mobile"
                         class="absolute right-0 top-12 z-50 flex w-64 max-w-[calc(100vw-1.5rem)] flex-col gap-1 rounded-2xl border border-violet-100 bg-white p-3 shadow-2xl dark:border-purple-900/60 dark:bg-[#1A1429]">
                        <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('home'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('home')])>Beranda</a>
                        <a href="{{ route('kenali-perasaan') }}" @if (request()->routeIs('kenali-perasaan')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('kenali-perasaan'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('kenali-perasaan')])>Kenali Perasaan</a>
                        <a href="{{ route('story') }}" @if (request()->routeIs('story')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('story'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('story')])>Ruang Cerita</a>
                        <a href="{{ route('messages') }}" @if (request()->routeIs('messages')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('messages'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('messages')])>Kata Penyemangat</a>
                        <a href="{{ route('bantuan') }}" @if (request()->routeIs('bantuan')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('bantuan'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('bantuan')])>Butuh Bantuan</a>
                        <a href="{{ route('tentang') }}" @if (request()->routeIs('tentang')) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm transition', 'bg-[#7138d3] font-bold text-white' => request()->routeIs('tentang'), 'font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60' => !request()->routeIs('tentang')])>Tentang Kami</a>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <main id="konten-utama" class="mx-auto w-full max-w-[1440px] px-4 pb-16 pt-5 sm:px-6 lg:px-10 lg:pt-7">
        @yield('content')
    </main>

    <footer class="relative overflow-hidden bg-[#151026] text-white dark:bg-[#0B0A11] dark:border-t dark:border-purple-950/60">
        <div aria-hidden="true" class="pointer-events-none absolute -left-10 -top-16 h-52 w-52 rounded-full border border-lime-300/20"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 right-12 h-64 w-64 rounded-full border border-violet-300/20"></div>
        
        <div class="relative mx-auto grid max-w-[1440px] gap-8 px-5 py-9 sm:px-8 md:grid-cols-[1.2fr_2fr] md:items-center lg:px-12">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" aria-hidden="true" class="h-12 w-12 object-contain">
                <div>
                    <p class="text-lg font-black tracking-tight">SAPA JIWA.</p>
                    <p class="text-xs font-semibold tracking-wide text-lime-300">Ruang aman untukmu</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-0.5 text-xs font-semibold text-white/75 md:justify-end">
                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Beranda</a>
                <a href="{{ route('kenali-perasaan') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Kenali Perasaan</a>
                <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Ruang Cerita</a>
                <a href="{{ route('messages') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Kata Penyemangat</a>
                <a href="{{ route('bantuan') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Butuh Bantuan</a>
                <a href="{{ route('tentang') }}" class="inline-flex min-h-[44px] items-center px-1 transition hover:text-lime-300">Tentang Kami</a>
            </div>

            <div class="flex flex-col md:flex-row items-center justify-between border-t border-white/10 pt-5 text-xs leading-relaxed text-white/60 md:col-span-2 gap-3 text-center md:text-left">
                <p>© {{ date('Y') }} SAPA JIWA. Bersama, kita lebih kuat. · MTs Muhammadiyah 1 Samarinda</p>
                <div class="flex flex-wrap items-center justify-center gap-3 text-white/70">
                    <span class="text-xs font-medium text-lime-300/90">Pemberdayaan Masyarakat Kelompok 9</span>
                    <span aria-hidden="true">·</span>
                    <span>SAPA JIWA bukan layanan darurat</span>
                </div>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
