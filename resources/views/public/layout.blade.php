<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SAPA JIWA')</title>
    <meta name="description" content="@yield('description', 'SAPA JIWA - pendampingan dan komunikasi konseling siswa MTs Muhammadiyah 1 Samarinda.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-teal-700 focus:ring-2 focus:ring-teal-500">
        Lompat ke konten
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight text-slate-900">
                SAPA JIWA
                <span class="ml-2 rounded-full bg-teal-50 px-2 py-1 text-xs font-medium text-teal-700 ring-1 ring-teal-200">MTs Muhammadiyah 1</span>
            </a>

            <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-slate-700 hover:text-teal-700">Beranda</a>
                <a href="{{ route('kenali-perasaan') }}" class="font-medium text-slate-700 hover:text-teal-700">Kenali Perasaan</a>
                <a href="{{ route('story') }}" class="font-medium text-slate-700 hover:text-teal-700">Ruang Cerita</a>
                <a href="{{ route('messages') }}" class="font-medium text-slate-700 hover:text-teal-700">Pesan untuk Jiwa</a>
                <a href="{{ route('bantuan') }}" class="font-medium text-slate-700 hover:text-teal-700">Butuh Bantuan</a>
                <a href="{{ route('tentang') }}" class="font-medium text-slate-700 hover:text-teal-700">Tentang Kami</a>

                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-teal-700 px-3 py-1.5 font-semibold text-white transition hover:bg-teal-800">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg bg-teal-700 px-3 py-1.5 font-semibold text-white transition hover:bg-teal-800">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="konten-utama" class="mx-auto max-w-5xl px-4 py-10">
        @yield('content')
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-10 text-xs text-slate-500">
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4">
            <p>
                SAPA JIWA &mdash; MTs Muhammadiyah 1 Samarinda. Bukan layanan darurat; dalam keadaan mendesak temui
                orang dewasa tepercaya atau petugas sekolah.
            </p>
            <a href="{{ route('tentang') }}" class="font-medium text-teal-700 hover:underline">Tentang &amp; privasi</a>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
