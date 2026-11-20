@extends('public.layout')

@section('title', 'Tentang Kami - SAPA JIWA')
@section('description', 'Tentang SAPA JIWA: visi, tujuan, dan perjalanan di balik pengembangan di MTs Muhammadiyah 1 Samarinda.')

@php
    $galeri = [
        ['berkas' => 'about-kkn-day-1.jpg', 'judul' => 'Sosialisasi program'],
        ['berkas' => 'about-kkn-day-2.jpg', 'judul' => 'Pendampingan penggunaan'],
        ['berkas' => 'about-kkn-additional.jpg', 'judul' => 'Dokumentasi kegiatan'],
    ];
@endphp

@section('content')
    {{-- 1. HERO SECTION PERSIS SESUAI SCREENSHOT LAMPIRAN --}}
    <section aria-labelledby="hero-judul" 
             class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] px-6 py-10 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:py-12 lg:px-12 lg:py-14 dark:border-purple-900/40">
        
        {{-- Foto Background Dokumentasi about-kkn-day-1.jpg --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <img src="{{ asset('assets/pages/tentang-kami/documentation/about-kkn-day-1.jpg') }}" 
                 alt="" 
                 class="h-full w-full object-cover object-[center_35%] opacity-80 dark:opacity-40">
            {{-- Gradient overlay lembut: lebih pekat di kiri agar teks mudah dibaca, transparan di kanan agar foto terlihat jelas --}}
            <div class="absolute inset-0 bg-gradient-to-r from-[#fbf8ff]/95 via-[#f8f2ff]/80 to-[#f3eaff]/45 dark:from-[#1E1830]/95 dark:via-[#161224]/85 dark:to-[#1E1830]/40"></div>
        </div>

        <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.1fr_.9fr] lg:gap-10">
            {{-- Teks Kiri sesuai screenshot --}}
            <div class="max-w-[540px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-1.5 text-xs font-black text-[#241334] shadow-sm">
                    Tentang Kami
                </p>
                <h1 id="hero-judul" class="mt-4 font-heading text-3xl font-black leading-[1.15] tracking-tight text-[#1e1035] sm:text-4xl lg:text-[2.9rem] dark:text-white">
                    Kenali Kami,<br>
                    Teman dalam<br>
                    <span class="text-[#65c71c] dark:text-lime-400">Setiap Cerita</span>
                </h1>
                <p class="mt-4 max-w-[460px] text-xs font-semibold leading-relaxed text-[#3c2954] sm:text-[13px] dark:text-slate-200">
                    SAPA JIWA hadir sebagai ruang digital yang mendukung siswa untuk mengenali perasaan, menyampaikan cerita, dan mendapatkan pendampingan melalui Guru BK.
                </p>
            </div>

            {{-- Gambar Kanan: heading 6.jpeg dengan bingkai putih membulat melayang di atas foto background --}}
            <div class="relative mx-auto flex w-full max-w-[480px] items-center justify-center lg:justify-end">
                <div class="relative overflow-hidden rounded-[2rem] border-4 border-white shadow-2xl dark:border-purple-900/60">
                    <img src="{{ asset('assets/pages/tentang-kami/heading 6.jpeg') }}"
                         alt="Ilustrasi Tentang Kami SAPA JIWA"
                         class="h-auto w-full object-cover"
                         width="1536" height="1024" fetchpriority="high">
                </div>
            </div>
        </div>
    </section>

    {{-- 2. PENGENALAN & LATAR BELAKANG --}}
    <section class="mt-10 grid gap-5 lg:grid-cols-2" aria-label="Pengenalan dan latar belakang SAPA JIWA">
        <article class="rounded-[1.6rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-8 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd] dark:text-purple-400">Pengenalan</p>
            <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#382653] sm:text-2xl dark:text-white">Apa Itu SAPA JIWA?</h2>
            <p class="mt-3 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                SAPA JIWA adalah situs pendampingan dan komunikasi antara siswa dengan Guru Bimbingan dan Konseling
                (BK) MTs Muhammadiyah 1 Samarinda.
            </p>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                Lewat SAPA JIWA, siswa punya tempat untuk mengenali perasaan, menuliskan cerita, membaca pesan
                penguat, dan menghubungi Guru BK tanpa harus menunggu waktu tertentu.
            </p>
        </article>

        <article class="rounded-[1.6rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-8 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd] dark:text-purple-400">Latar belakang</p>
            <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#382653] sm:text-2xl dark:text-white">Mengapa SAPA JIWA Hadir?</h2>
            <p class="mt-3 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                Tidak semua siswa mudah menceritakan apa yang dirasakan. Ada yang memilih diam karena takut, malu,
                bingung, atau merasa tidak punya tempat bercerita.
            </p>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                SAPA JIWA hadir sebagai jalan yang lebih ramah: mendekatkan siswa dengan Guru BK, dan mengingatkan
                bahwa meminta bantuan bukan hal yang memalukan.
            </p>
        </article>
    </section>

    {{-- 3. VISI & TUJUAN (DIBEDAKAN WARNA, SEJAJAR, SESUAI LAMPIRAN) --}}
    <section class="mt-8 grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2" aria-labelledby="arah-judul">
        <h2 id="arah-judul" class="sr-only">Visi dan Tujuan SAPA JIWA</h2>

        {{-- Kartu Visi: Latar Ungu dengan Logo Visi & Sparkle --}}
        <div class="relative isolate flex flex-col justify-between overflow-hidden rounded-[1.8rem] border border-[#e3d3fd] bg-[#f4ecff] p-6 shadow-sm transition hover:shadow-md sm:p-7 dark:border-purple-900/50 dark:bg-[#201633]"
             style="background-color: #f4ecff;">
            <span aria-hidden="true" class="pointer-events-none absolute right-6 top-6 select-none text-2xl font-black text-[#8b5cf6] dark:text-purple-400">✦</span>
            
            <div class="flex flex-col sm:flex-row items-start gap-5">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[#e8d7fd] p-2.5 shadow-xs dark:bg-purple-950/80"
                     style="background-color: #e8d7fd;">
                    <img src="{{ asset('assets/pages/tentang-kami/logo/logo_visi.png') }}" 
                         alt="Logo Visi SAPA JIWA" 
                         class="h-full w-full object-contain">
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-heading text-2xl font-black tracking-tight text-[#2d184d] dark:text-white">
                        Visi
                    </h3>
                    <p class="mt-3 text-xs sm:text-[13px] font-semibold leading-relaxed text-[#4d3a66] dark:text-slate-200">
                        Menjadi ruang digital yang mendukung kesejahteraan emosional siswa dan mempererat komunikasi dengan Guru Bimbingan dan Konseling.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kartu Tujuan (Misi): Latar Hijau dengan Logo Misi & Sparkle --}}
        <div class="relative isolate flex flex-col justify-between overflow-hidden rounded-[1.8rem] border border-[#cdeec0] bg-[#eefbe8] p-6 shadow-sm transition hover:shadow-md sm:p-7 dark:border-emerald-900/50 dark:bg-[#152919]"
             style="background-color: #eefbe8;">
            <span aria-hidden="true" class="pointer-events-none absolute right-6 top-6 select-none text-2xl font-black text-[#84cc16] dark:text-lime-400">✦</span>
            
            <div class="flex flex-col sm:flex-row items-start gap-5">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[#d7f5c4] p-2.5 shadow-xs dark:bg-emerald-950/80"
                     style="background-color: #d7f5c4;">
                    <img src="{{ asset('assets/pages/tentang-kami/logo/logo_misi.png') }}" 
                         alt="Logo Tujuan SAPA JIWA" 
                         class="h-full w-full object-contain">
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-heading text-2xl font-black tracking-tight text-[#1c3319] dark:text-white">
                        Tujuan
                    </h3>
                    <ul class="mt-3 space-y-2 text-xs sm:text-[13px] font-semibold leading-relaxed text-[#354f2c] dark:text-slate-200">
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7138d3] text-[10px] font-black text-white shadow-xs" style="background-color: #7138d3;" aria-hidden="true">✓</span>
                            <span>Membantu siswa mengenal perasaan.</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7138d3] text-[10px] font-black text-white shadow-xs" style="background-color: #7138d3;" aria-hidden="true">✓</span>
                            <span>Mendorong siswa untuk berani menyampaikan cerita.</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7138d3] text-[10px] font-black text-white shadow-xs" style="background-color: #7138d3;" aria-hidden="true">✓</span>
                            <span>Mempermudah komunikasi siswa dengan Guru BK.</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7138d3] text-[10px] font-black text-white shadow-xs" style="background-color: #7138d3;" aria-hidden="true">✓</span>
                            <span>Mendukung proses pendampingan siswa di lingkungan sekolah.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. GALERI KEGIATAN: "Dibalik Layar SAPA JIWA" TANPA DESKRIPSI TEKS BAWAH --}}
    <section class="mt-10" aria-labelledby="galeri-judul">
        <div class="max-w-[620px]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd] dark:text-purple-400">Galeri kegiatan</p>
            <h2 id="galeri-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">
                Dibalik Layar SAPA JIWA
            </h2>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-3">
            @foreach ($galeri as $foto)
                <div class="group overflow-hidden rounded-[1.6rem] border border-[#eee5fb] bg-white shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition-all duration-200 hover:-translate-y-1 hover:border-[#d5c0f4] hover:shadow-lg dark:border-purple-900/40 dark:bg-[#1A1429]">
                    <img src="{{ asset('assets/pages/tentang-kami/documentation/' . $foto['berkas']) }}"
                         alt="{{ $foto['judul'] }} - Dokumentasi SAPA JIWA"
                         class="aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-105" 
                         loading="lazy" width="1100" height="825">
                </div>
            @endforeach
        </div>
    </section>

    {{-- 5. BAGIAN PENUTUP: TEKS & GAMBAR BODY 6 SEJAJAR BUKAN DI BAWAHNYA --}}
    <section aria-labelledby="penutup-judul" 
             class="relative isolate mt-10 overflow-hidden rounded-[2rem] border border-[#d6c4fb] bg-[#e6dcfd] p-6 shadow-sm sm:p-9 lg:p-10 dark:border-purple-900/40 dark:bg-[#1E1630]">
        
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border-[18px] border-white/40 dark:border-purple-900/30"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#c9f36b]/40 blur-2xl"></div>

        <div class="relative z-10 grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-7">
                <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#6a3db2] dark:text-purple-300">
                    Bersama, kita lebih kuat
                </p>
                <h2 id="penutup-judul" class="mt-2 font-heading text-2xl font-extrabold leading-tight text-[#38215f] sm:text-3xl dark:text-white">
                    Setiap Cerita Layak Didengar.
                </h2>
                <p class="mt-3 max-w-lg text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">
                    Kamu tidak harus menunggu sampai keadaan terasa berat. Mulai dari hal kecil yang ingin kamu ceritakan.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('kenali-perasaan') }}" class="inline-flex items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] shadow-xs transition hover:bg-[#d7f88b]">
                        <span>Kenali perasaanmu</span>
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('story') }}" class="inline-flex items-center gap-2 rounded-full bg-[#6230b3] px-5 py-3 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#51239d]">
                        <span>Mulai bercerita</span>
                        <span aria-hidden="true">→</span>
                    </a>
                    @guest
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-full border border-[#c3aef0] bg-white/70 px-5 py-3 text-xs font-extrabold text-[#4d2b86] transition hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/60 dark:text-purple-200 dark:hover:bg-purple-900/60">
                            Masuk
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-full border border-[#c3aef0] bg-white/70 px-5 py-3 text-xs font-extrabold text-[#4d2b86] transition hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/60 dark:text-purple-200 dark:hover:bg-purple-900/60">
                            Buka dashboard
                        </a>
                    @endguest
                </div>
            </div>

            {{-- Gambar Body 6 Sejajar dengan teks (berdampingan di desktop) --}}
            <div class="flex items-center justify-center lg:col-span-5">
                <div class="relative w-full overflow-hidden rounded-[1.6rem] border-2 border-white/70 shadow-lg dark:border-purple-900/40">
                    <img src="{{ asset('assets/pages/tentang-kami/body 6.jpg') }}" 
                         alt="Ilustrasi siswa dan siswi SAPA JIWA" 
                         class="h-auto w-full object-cover">
                </div>
            </div>
        </div>
    </section>
@endsection
