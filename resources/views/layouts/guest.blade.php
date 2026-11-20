<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SAPA JIWA — MTs Muhammadiyah 1 Samarinda')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans text-slate-800 antialiased selection:bg-purple-500 selection:text-white">
    @if (View::hasSection('full_page') || request()->routeIs('login'))
        @yield('content')
    @else
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-purple-100/90 via-purple-50/50 to-white px-4 py-12 sm:px-6 lg:px-8">
            {{-- Ornamen Dekoratif Abstrak & Bintang/Hati di Background --}}
            <div class="pointer-events-none absolute top-12 left-8 text-purple-300/80 sm:left-16 lg:left-24">
                <svg class="h-10 w-10 sm:h-12 sm:w-12 animate-pulse" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                </svg>
            </div>
            <div class="pointer-events-none absolute top-20 left-1/4 text-purple-400/60 hidden sm:block">
                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            </div>
            <div class="pointer-events-none absolute top-16 right-8 text-purple-400/70 sm:right-16 lg:right-32">
                <svg class="h-8 w-8" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            </div>
            <div class="pointer-events-none absolute bottom-10 right-4 h-64 w-64 rounded-full bg-purple-200/40 blur-3xl"></div>

            {{-- Identitas Header Atas --}}
            <div class="relative z-10 mb-8 text-center">
                <a href="{{ route('home') }}" class="group inline-flex flex-col items-center focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 rounded-2xl p-2 transition-transform hover:scale-[1.02]">
                    <p class="text-xs font-bold tracking-widest text-emerald-600 sm:text-sm">
                        MTS MUHAMMADIYAH 1 SAMARINDA
                    </p>
                    <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl" style="font-family: 'Space Grotesk', sans-serif;">
                        SAPA JIWA
                    </h1>
                    <div class="mx-auto mt-2 h-1.5 w-36 rounded-full bg-emerald-400 sm:w-44 transition-all group-hover:w-52"></div>
                </a>
            </div>

            {{-- Card Container --}}
            <div class="relative z-10 w-full max-w-md rounded-3xl border border-purple-200/80 bg-white p-8 shadow-xl shadow-purple-200/30 sm:p-10">
                @if (session('status'))
                    <div class="mb-4 flex items-center gap-2 rounded-xl bg-emerald-50 border border-emerald-200/80 p-3 text-sm text-emerald-800">
                        <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>

            <p class="relative z-10 mt-6 text-center text-xs text-slate-400">
                Bukan layanan darurat. Jika dalam bahaya, segera temui orang dewasa tepercaya atau petugas sekolah.
            </p>
        </div>
    @endif
</body>
</html>
