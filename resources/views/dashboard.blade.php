@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — SAPA JIWA')

@section('content')
@php
    $routeCerita = Route::has('story') ? route('story') : (Route::has('ruang-cerita') ? route('ruang-cerita') : url('/ruang-cerita'));
    $routeKenali = Route::has('kenali-perasaan') ? route('kenali-perasaan') : url('/kenali-perasaan');
@endphp

<div class="space-y-8">

    {{-- =================================================================
         1. HERO SECTION DASHBOARD (HEADING)
         Aset: heading_profile_siswa.png
         Referensi visual: contoh_halaman/7.png & heading_profile_siswa.png
    ================================================================== --}}
    <section aria-label="Sapaan Siswa" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <a href="{{ $routeCerita }}" 
           class="group block relative w-full focus:outline-none focus:ring-2 focus:ring-purple-500 rounded-3xl overflow-hidden"
           title="Mulai Bercerita di Ruang Cerita">
            <img src="{{ asset('assets/pages/dashboard/siswa/fiks/heading_profile_siswa.png') }}"
                 alt="Bagaimana kabarmu hari ini? Tak apa jika hari ini terasa berbeda. Kamu selalu punya ruang untuk bercerita. Mulai Bercerita"
                 class="w-full h-auto object-cover rounded-3xl transition-transform duration-300 group-hover:scale-[1.008]"
                 loading="eager"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

            {{-- Fallback jika aset gambar tidak dapat dimuat --}}
            <div style="display: none;" class="p-6 sm:p-10 flex flex-col lg:flex-row items-center justify-between gap-8">
                <div class="max-w-xl">
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                        Bagaimana kabarmu hari ini?
                    </h1>
                    <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                        Tak apa jika hari ini terasa berbeda. Kamu selalu punya ruang untuk bercerita.
                    </p>
                    <div class="mt-6">
                        <span class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-7 py-3.5 text-base font-bold text-white shadow-md shadow-purple-600/25">
                            <span>Mulai Bercerita</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </div>
            </div>
        </a>
    </section>

    {{-- =================================================================
         2. MENU AKSES CEPAT (2 KARTU: KENALI PERASAAN & RUANG CERITA)
         - Kenali Perasaan: Latar Belakang Ungu + logo kenali perasaan.png
         - Ruang Cerita: Latar Belakang Hijau + logo ruang cerita.png
         (Pesan untuk Jiwa, Butuh Bantuan, dan Tentang Kami ditiadakan)
    ================================================================== --}}
    <section aria-label="Akses Cepat" class="grid grid-cols-1 gap-6 md:grid-cols-2">
        
        {{-- KARTU 1: KENALI PERASAAN (CONTAINER UNGU) --}}
        <a href="{{ $routeKenali }}" 
           class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-[#E9D5FF] bg-gradient-to-br from-[#F5EEFF] via-[#FAF5FF] to-[#EDE4FA] p-7 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-purple-400 hover:shadow-xl hover:shadow-purple-500/10 dark:border-purple-900/60 dark:bg-gradient-to-br dark:from-[#1E182E] dark:via-[#1A1528] dark:to-[#161222] dark:hover:border-purple-700">
            
            {{-- Hiasan Glow Lingkaran Lembut --}}
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-purple-300/25 blur-xl dark:bg-purple-800/20"></div>

            <div>
                {{-- Logo Kenali Perasaan --}}
                <div class="mb-5 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-white/80 p-2 shadow-xs ring-1 ring-purple-200/70 transition-transform duration-300 group-hover:scale-105 dark:bg-purple-950/40 dark:ring-purple-800/60">
                    <img src="{{ asset('assets/pages/dashboard/siswa/fiks/logo kenali perasaan.png') }}" 
                         alt="Logo Kenali Perasaan" 
                         class="h-full w-full object-contain">
                </div>

                {{-- Judul & Deskripsi --}}
                <h3 class="font-heading text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Kenali Perasaan
                </h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 dark:text-purple-200/80">
                    Yuk, pahami apa yang sedang kamu rasakan.
                </p>
            </div>

            {{-- Tombol Aksi Buka --}}
            <div class="mt-6 flex items-center gap-2 pt-2 text-sm font-bold text-purple-600 transition-colors group-hover:text-purple-700 dark:text-purple-400 dark:group-hover:text-purple-300">
                <span>Buka</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-purple-600/10 transition-transform duration-300 group-hover:translate-x-1 group-hover:bg-purple-600 group-hover:text-white dark:bg-purple-500/20">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </div>
        </a>

        {{-- KARTU 2: RUANG CERITA (CONTAINER HIJAU) --}}
        <a href="{{ $routeCerita }}" 
           class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-[#BBF7D0] bg-gradient-to-br from-[#F0FDF4] via-[#F6FDF8] to-[#E5F9EA] p-7 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-emerald-400 hover:shadow-xl hover:shadow-emerald-500/10 dark:border-emerald-900/60 dark:bg-gradient-to-br dark:from-[#13221C] dark:via-[#102018] dark:to-[#0D1A14] dark:hover:border-emerald-700">
            
            {{-- Hiasan Glow Lingkaran Lembut --}}
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-emerald-300/25 blur-xl dark:bg-emerald-800/20"></div>

            <div>
                {{-- Logo Ruang Cerita --}}
                <div class="mb-5 inline-flex h-16 w-20 items-center justify-center rounded-2xl bg-white/80 p-2 shadow-xs ring-1 ring-emerald-200/70 transition-transform duration-300 group-hover:scale-105 dark:bg-emerald-950/40 dark:ring-emerald-800/60">
                    <img src="{{ asset('assets/pages/dashboard/siswa/fiks/logo ruang cerita.png') }}" 
                         alt="Logo Ruang Cerita" 
                         class="h-full w-full object-contain">
                </div>

                {{-- Judul & Deskripsi --}}
                <h3 class="font-heading text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Ruang Cerita
                </h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 dark:text-emerald-200/80">
                    Ceritakan hal yang ingin kamu sampaikan kepada Guru BK.
                </p>
            </div>

            {{-- Tombol Aksi Buka --}}
            <div class="mt-6 flex items-center gap-2 pt-2 text-sm font-bold text-emerald-600 transition-colors group-hover:text-emerald-700 dark:text-emerald-400 dark:group-hover:text-emerald-300">
                <span>Buka</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600/10 transition-transform duration-300 group-hover:translate-x-1 group-hover:bg-emerald-600 group-hover:text-white dark:bg-emerald-500/20">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </div>
        </a>

    </section>

    {{-- =================================================================
         3. BODY BAWAH (GURU BK SIAP MENDENGARKAN)
         Aset: body_bawah_profile _siswa.png
         Referensi visual: contoh_halaman/7.png & body_bawah_profile _siswa.png
    ================================================================== --}}
    <section aria-label="Layanan Guru BK" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <a href="{{ $routeCerita }}" 
           class="group block relative w-full focus:outline-none focus:ring-2 focus:ring-purple-500 rounded-3xl overflow-hidden"
           title="Ayo Konsultasi bersama Guru BK di Ruang Cerita">
            <img src="{{ asset('assets/pages/dashboard/siswa/fiks/body_bawah_profile _siswa.png') }}"
                 alt="Guru BK Siap Mendengarkan - Kamu bisa bercerita kapan saja, baik tentang perasaan, masalah di sekolah, atau hal lainnya. Ayo Konsultasi"
                 class="w-full h-auto object-cover rounded-3xl transition-transform duration-300 group-hover:scale-[1.008]"
                 loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

            {{-- Fallback jika aset gambar tidak dapat dimuat --}}
            <div style="display: none;" class="p-6 sm:p-8 flex flex-col justify-between">
                <div class="grid grid-cols-1 items-center gap-6 sm:grid-cols-12">
                    <div class="sm:col-span-8">
                        <div class="mb-3 inline-flex items-center gap-2 rounded-xl bg-purple-50 px-3 py-1 text-xs font-bold text-purple-700 dark:bg-purple-950/80 dark:text-purple-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" />
                            </svg>
                            Pendampingan Privat
                        </div>
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Guru BK Siap Mendengarkan</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Kamu bisa bercerita kapan saja, baik tentang perasaan, masalah di sekolah, atau hal lainnya.
                        </p>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <span class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-purple-700">
                        <span>Ayo Konsultasi</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </span>
                </div>
            </div>
        </a>
    </section>

    {{-- =================================================================
         4. KUTIPAN MOTIVASI (Referensi visual: 7.png)
    ================================================================== --}}
    <section aria-label="Kutipan Motivasi" class="rounded-3xl border border-purple-100/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A] flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-400">
                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                </svg>
            </div>
            <div>
                <blockquote class="text-base sm:text-lg font-bold leading-relaxed text-slate-800 dark:text-white">
                    &ldquo;Langkah kecil untuk memahami diri sendiri adalah awal dari perubahan yang berarti.&rdquo;
                </blockquote>
                <p class="mt-1 text-xs font-semibold text-purple-600/80 dark:text-purple-400/80">Pesan Harian SAPA JIWA</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Aktif Mendampingi</span>
        </div>
    </section>

</div>
@endsection
