<!DOCTYPE html>
<html lang="id" class="scroll-smooth" x-data="{ darkMode: false }"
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
    <meta name="theme-color" content="#faf7ff">
    <title>@yield('title', 'SAPA JIWA')</title>
    <meta name="description" content="@yield('description', 'SAPA JIWA — ruang aman untuk mengenali perasaan dan bercerita bersama Guru BK MTs Muhammadiyah 1 Samarinda.')">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#faf7ff] font-sans text-[#241b3a] antialiased selection:bg-[#d9c5ff] selection:text-[#32156d] dark:bg-[#0F0E17] dark:text-[#EAE7F2] transition-colors duration-200">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:text-[#5424a8] focus:shadow-lg">Lompat ke konten</a>

    <header class="relative z-30 border-b border-violet-100/80 bg-white/90 backdrop-blur-xl dark:border-purple-900/40 dark:bg-[#161224]/90 transition-colors">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-10">
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="SAPA JIWA — Beranda">
                <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" aria-hidden="true" class="h-10 w-10 object-contain transition-transform duration-300 group-hover:-rotate-6">
                <span class="text-[15px] font-black leading-tight tracking-tight text-[#2b1b49] dark:text-white">SAPA JIWA<span class="mt-0.5 block text-[9px] font-bold tracking-[.13em] text-[#8b70b5] dark:text-purple-300">RUANG AMAN UNTUKMU</span></span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 xl:flex">
                <a href="{{ route('home') }}" @class(['rounded-full px-4 py-2 text-[12px] font-extrabold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('home'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('home')])>Beranda</a>
                <a href="{{ route('kenali-perasaan') }}" @class(['rounded-full px-4 py-2 text-[12px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('kenali-perasaan'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('kenali-perasaan')])>Kenali Perasaan</a>
                <a href="{{ route('story') }}" @class(['rounded-full px-4 py-2 text-[12px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('story'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('story')])>Ruang Cerita</a>
                <a href="{{ route('messages') }}" @class(['rounded-full px-4 py-2 text-[12px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('messages'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('messages')])>Pesan untuk Jiwa</a>
                <a href="{{ route('bantuan') }}" @class(['rounded-full px-4 py-2 text-[12px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('bantuan'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('bantuan')])>Butuh Bantuan</a>
                <a href="{{ route('tentang') }}" @class(['rounded-full px-4 py-2 text-[12px] font-bold transition', 'bg-[#7138d3] text-white shadow-md shadow-violet-200 dark:shadow-none' => request()->routeIs('tentang'), 'text-[#594d70] hover:bg-violet-50 hover:text-[#7138d3] dark:text-slate-300 dark:hover:bg-purple-950/60 dark:hover:text-purple-300' => !request()->routeIs('tentang')])>Tentang Kami</a>
            </nav>

            <div class="flex shrink-0 items-center gap-2.5">
                {{-- Tombol Toggle Tema (Terang / Gelap) Referensi 4.png --}}
                <button @click="darkMode = !darkMode"
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-violet-100 bg-white text-[#6030aa] shadow-xs transition hover:bg-violet-50 dark:border-purple-800/60 dark:bg-[#201833] dark:text-purple-300 dark:hover:bg-[#2A1F45]"
                        :title="darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
                        aria-label="Alihkan mode tema gelap/terang">
                    <svg x-show="!darkMode" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full bg-[#28183f] px-5 py-2.5 text-xs font-extrabold text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#3a245c] dark:bg-purple-600 dark:hover:bg-purple-500">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-[#28183f] px-5 py-2.5 text-xs font-extrabold text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#3a245c] dark:bg-purple-600 dark:hover:bg-purple-500">Masuk</a>
                @endauth
                <details class="relative xl:hidden">
                    <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full border border-violet-100 bg-white text-[#6030aa] shadow-xs hover:bg-violet-50 dark:border-purple-800/60 dark:bg-[#201833] dark:text-purple-300" aria-label="Buka menu navigasi">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </summary>
                    <nav aria-label="Navigasi mobile" class="absolute right-0 top-12 z-50 flex w-64 flex-col gap-1 rounded-2xl border border-violet-100 bg-white p-3 shadow-2xl dark:border-purple-900/60 dark:bg-[#1A1429]">
                        <a href="{{ route('home') }}" class="rounded-xl px-4 py-3 text-sm font-bold text-[#6030aa] hover:bg-violet-50 dark:text-purple-300 dark:hover:bg-purple-950/60">Beranda</a>
                        <a href="{{ route('kenali-perasaan') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60">Kenali Perasaan</a>
                        <a href="{{ route('story') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60">Ruang Cerita</a>
                        <a href="{{ route('messages') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60">Pesan untuk Jiwa</a>
                        <a href="{{ route('bantuan') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60">Butuh Bantuan</a>
                        <a href="{{ route('tentang') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-[#514568] hover:bg-violet-50 dark:text-slate-200 dark:hover:bg-purple-950/60">Tentang Kami</a>
                    </nav>
                </details>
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
                    <p class="text-[10px] font-semibold tracking-wide text-lime-300">Ruang aman untukmu</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-3 text-xs font-semibold text-white/75 md:justify-end">
                <a href="{{ route('home') }}" class="transition hover:text-lime-300">Beranda</a>
                <a href="{{ route('kenali-perasaan') }}" class="transition hover:text-lime-300">Kenali Perasaan</a>
                <a href="{{ route('story') }}" class="transition hover:text-lime-300">Ruang Cerita</a>
                <a href="{{ route('messages') }}" class="transition hover:text-lime-300">Pesan untuk Jiwa</a>
                <a href="{{ route('bantuan') }}" class="transition hover:text-lime-300">Butuh Bantuan</a>
                <a href="{{ route('tentang') }}" class="transition hover:text-lime-300">Tentang Kami</a>
            </div>

            <div class="flex flex-col md:flex-row items-center justify-between border-t border-white/10 pt-5 text-[11px] leading-relaxed text-white/50 md:col-span-2 gap-3">
                <p>© 2025 SAPA JIWA. Bersama, kita lebih kuat. · MTs Muhammadiyah 1 Samarinda</p>
                <div class="flex items-center gap-4 text-white/60">
                    <span class="text-[10px] font-medium text-lime-300/80">KKN Kelompok 9</span>
                    <span aria-hidden="true">·</span>
                    <span>SAPA JIWA bukan layanan darurat</span>
                </div>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
