@extends('public.layout')

@section('title', 'Butuh Bantuan - SAPA JIWA')
@section('description', 'Panduan bantuan SAPA JIWA dan batas layanan yang tersedia di sekolah.')

@php
    $situasi = [
        [
            'slug' => 'pribadi',
            'kategori' => 'Emosi & diri sendiri',
            'judul' => 'Masalah pribadi',
            'ringkas' => 'Rasa cemas, sedih mendalam, atau tekanan yang mengganggu keseharianmu.',
            'lanjut' => 'Merasa cemas berlebihan, sedih tanpa sebab yang jelas, atau kesulitan menerima diri sendiri adalah hal yang wajar untuk mulai kamu tuliskan atau bicarakan dengan orang yang kamu percaya.',
            'bg' => 'bg-[#f2e8ff] dark:bg-purple-950/70',
            'teks' => 'text-[#7540c2] dark:text-purple-200',
            'frame_bg' => 'bg-[#f4efff] dark:bg-[#d4c6ee]',
            'img_class' => 'h-full w-full object-contain mix-blend-multiply dark:brightness-95',
            'frame_pad' => 'p-2',
            'gambar' => 'assets/pages/butuh-bantuan/body/hbb_1.jpg',
        ],
        [
            'slug' => 'pertemanan',
            'kategori' => 'Sosial & sekolah',
            'judul' => 'Masalah pertemanan',
            'ringkas' => 'Konflik dengan teman sebaya, kesepian, atau menghadapi perundungan.',
            'lanjut' => 'Mengalami konflik dengan teman, merasa dikucilkan, atau menjadi korban perundungan di sekolah. Kamu berhak mendapat perlindungan.',
            'bg' => 'bg-[#e9f1ff] dark:bg-sky-950/70',
            'teks' => 'text-[#3f6bb0] dark:text-sky-200',
            'frame_bg' => 'bg-[#edf3ff] dark:bg-[#231b38]',
            'img_class' => 'h-full w-full object-cover object-center dark:brightness-90',
            'frame_pad' => '',
            'gambar' => 'assets/pages/butuh-bantuan/body/hbb_3.jpg',
        ],
        [
            'slug' => 'keluarga',
            'kategori' => 'Hubungan anak & orang tua',
            'judul' => 'Masalah keluarga',
            'ringkas' => 'Beda pendapat dengan orang tua, sulit bercerita di rumah, atau tekanan keluarga.',
            'lanjut' => 'Mengalami perbedaan pendapat dengan orang tua, merasa belum didengarkan, atau suasana rumah yang membuatmu tidak tenang adalah hal yang wajar dialami remaja. Mulailah dengan memilih waktu yang tenang untuk menyampaikan perasaanmu tanpa saling menyalahkan. Jika masih sulit bicara langsung, kamu bisa menuliskan isi hatimu di Ruang Cerita atau meminta pendampingan Guru BK di sekolah.',
            'bg' => 'bg-[#e6f7f2] dark:bg-emerald-950/70',
            'teks' => 'text-[#2c7f68] dark:text-emerald-200',
            'frame_bg' => 'bg-[#f1f8f6] dark:bg-[#d4c6ee]',
            'img_class' => 'h-full w-full object-contain mix-blend-multiply dark:brightness-95',
            'frame_pad' => 'p-2',
            'gambar' => 'assets/pages/butuh-bantuan/body/hbb_2.jpg',
        ],
        [
            'slug' => 'akademik',
            'kategori' => 'Belajar & sekolah',
            'judul' => 'Masalah akademik',
            'ringkas' => 'Kesulitan belajar, kecemasan ujian, atau tekanan nilai di sekolah.',
            'lanjut' => 'Kesulitan memahami pelajaran, stres menghadapi ujian, atau beban tugas yang terasa terlalu berat. Kamu bisa mulai menuliskan beban belajarmu dan mencari dukungan yang sesuai.',
            'bg' => 'bg-[#fff0e2] dark:bg-amber-950/70',
            'teks' => 'text-[#a9692c] dark:text-amber-200',
            'frame_bg' => 'bg-[#fbf4ee] dark:bg-[#d4c6ee]',
            'img_class' => 'h-full w-full object-contain mix-blend-multiply dark:brightness-95',
            'frame_pad' => 'p-2',
            'gambar' => 'assets/pages/butuh-bantuan/body/hbb_4.jpg',
        ],
    ];

    $pendamping = [
        ['judul' => 'Guru BK', 'isi' => 'Bicara langsung di ruang BK pada jam sekolah. Di aplikasi, kamu dapat menuliskan cerita di Ruang Cerita.'],
        ['judul' => 'Orang tua atau keluarga', 'isi' => 'Ceritakan kepada orang dewasa di rumah yang kamu percaya dan membuatmu aman untuk terbuka.'],
        ['judul' => 'Guru / wali kelas', 'isi' => 'Bila lebih nyaman, kamu boleh meminta bantuan wali kelas atau guru yang kamu percaya.'],
        ['judul' => 'Layanan profesional', 'isi' => 'Untuk masalah yang butuh penanganan lanjutan, sekolah dapat membantu merujuk ke tenaga profesional.'],
    ];

    $panduanKeluarga = [
        [
            'judul' => 'Sampaikan perasaan dengan tenang',
            'isi' => 'Pilih waktu saat suasana rumah sedang santai. Gunakan kalimat yang jujur tentang perasaanmu, misalnya "Aku merasa sedih saat..." daripada langsung menyalahkan.',
        ],
        [
            'judul' => 'Hadapi beda pendapat dengan sehat',
            'isi' => 'Wajar jika kamu dan orang tua punya pandangan berbeda. Dengarkan dulu maksud mereka, lalu jelaskan alasanmu pelan-pelan tanpa berteriak atau memendam terus-menerus.',
        ],
        [
            'judul' => 'Jaga komunikasi sehat di keluarga',
            'isi' => 'Komunikasi tidak harus langsung panjang. Mulai dari obrolan kecil setiap hari agar kamu dan orang tua lebih mudah saling memahami kebutuhan masing-masing.',
        ],
        [
            'judul' => 'Cari bantuan jika terasa terlalu berat',
            'isi' => 'Kalau masalah di rumah membuatmu takut, sedih berkepanjangan, atau sulit belajar, jangan dipendam sendiri. Temui Guru BK, wali kelas, atau orang dewasa tepercaya.',
        ],
    ];

    $langkah = [
        ['judul' => 'Masuk ke akun SAPA JIWA', 'isi' => 'Gunakan akun SAPA JIWA milikmu.'],
        ['judul' => 'Buka Ruang Cerita', 'isi' => 'Tuliskan apa yang sedang kamu rasakan pada ruang percakapan pribadi.'],
        ['judul' => 'Lanjutkan kapan saja', 'isi' => 'Ceritamu tersimpan di ruang pribadimu dan bisa kamu buka kembali.'],
    ];
@endphp

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-6 pb-8 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:px-12 lg:py-11 dark:border-purple-900/40 dark:bg-gradient-to-br dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
        <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45 dark:border-purple-900/20"></div>
        <div aria-hidden="true" class="absolute -bottom-20 left-1/3 -z-10 h-48 w-48 rounded-full bg-[#d9c3ff]/40 blur-2xl dark:bg-purple-950/40"></div>
        <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.05fr_.95fr] lg:gap-10">
            <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[10px] font-black uppercase tracking-[.13em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Pusat dukungan siswa
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.3rem] font-extrabold leading-[1] tracking-[-.05em] text-[#38215f] sm:text-5xl lg:text-[3.6rem] dark:text-white">
                    Tidak Harus Menghadapi <span class="text-[#7a43c5] dark:text-purple-400">Semuanya Sendirian.</span>
                </h1>
                <p class="mt-5 max-w-[480px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base dark:text-slate-300">
                    Setiap orang pernah mengalami masa sulit. Tidak apa-apa meminta bantuan. Ada orang-orang yang siap mendengarkan dan menemanimu.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-xs font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] dark:shadow-none">
                        <span>Buka Ruang Cerita</span><span aria-hidden="true">→</span>
                    </a>
                    <button type="button" data-open-onboarding class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/90 px-5 py-3 text-xs font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/50 dark:text-purple-200 dark:hover:bg-purple-900/60">
                        <span>Putar Panduan Aplikasi</span>
                    </button>
                    <a href="#kapan-bantuan" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/70 px-5 py-3 text-xs font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/30 dark:text-purple-300 dark:hover:bg-purple-900/50">Lihat Daftar Situasi</a>
                </div>
            </div>
            <div class="relative mx-auto flex w-full max-w-[560px] items-center justify-center">
                <div class="relative overflow-hidden rounded-[1.6rem] border border-[#eadfff] shadow-[0_16px_40px_-20px_rgba(91,48,151,.25)] dark:border-purple-900/40">
                    <img src="{{ asset('assets/pages/butuh-bantuan/heading 5.png') }}" alt="Ilustrasi Butuh Bantuan SAPA JIWA" class="h-auto w-full object-cover dark:brightness-95" width="1639" height="959" fetchpriority="high">
                </div>
            </div>
        </div>
    </section>

    <section id="kapan-bantuan" class="mt-10" aria-labelledby="kapan-judul">
        <div class="max-w-[700px]">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#8a65bd] dark:text-purple-400">Kenali situasi</p>
            <h2 id="kapan-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Terkadang, Kita Memang Butuh Bantuan</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                Kalau sesuatu membuatmu tidak nyaman, sedih, takut, atau sulit menjalani hari, kamu boleh bercerita pada orang yang kamu percaya.
            </p>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            @foreach ($situasi as $item)
                <button type="button"
                        data-dialog-target="dialog-{{ $item['slug'] }}"
                        aria-haspopup="dialog"
                        class="group flex flex-col sm:flex-row items-center sm:items-stretch overflow-hidden rounded-[1.6rem] border border-[#eee5fb] bg-white p-4 text-left shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition-all duration-200 hover:-translate-y-1 hover:border-[#d5c0f4] hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-900/40 dark:bg-[#1A1429]">
                    <div class="relative flex h-44 w-full shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-[#ece3fa] {{ $item['frame_bg'] }} {{ $item['frame_pad'] }} sm:h-44 sm:w-44 md:w-48 dark:border-purple-400/20">
                        <img src="{{ asset($item['gambar']) }}" 
                             alt="{{ $item['judul'] }}" 
                             class="{{ $item['img_class'] }} transition-transform duration-300 group-hover:scale-105"
                             loading="lazy">
                    </div>
                    <div class="mt-3.5 flex min-w-0 flex-1 flex-col justify-between sm:mt-0 sm:pl-5">
                        <div>
                            <span class="inline-block rounded-full {{ $item['bg'] }} px-2.5 py-0.5 text-xs font-black uppercase tracking-[.08em] {{ $item['teks'] }}">
                                {{ $item['kategori'] }}
                            </span>
                            <span class="mt-2 block font-heading text-base font-extrabold leading-snug text-[#382653] dark:text-white sm:text-lg">
                                {{ $item['judul'] }}
                            </span>
                            <span class="mt-1.5 block text-xs font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                                {{ $item['ringkas'] }}
                            </span>
                        </div>
                        <span class="mt-4 flex min-h-[44px] items-center gap-1.5 text-xs font-extrabold uppercase tracking-[.08em] text-[#7540c2] group-hover:underline dark:text-purple-400">
                            <span>Baca Penjelasan</span>
                            <span aria-hidden="true">→</span>
                        </span>
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    <section id="komunikasi-keluarga" class="mt-10 rounded-[1.7rem] border border-[#d6efe7] bg-white px-6 py-7 shadow-sm sm:px-9 dark:border-emerald-900/40 dark:bg-[#1A1429]" aria-labelledby="keluarga-judul">
        <div class="max-w-[680px]">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#2c7f68] dark:text-emerald-400">Hubungan anak &amp; orang tua</p>
            <h2 id="keluarga-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Menjaga Komunikasi Sehat di Rumah</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                Permasalahan remaja tidak hanya datang dari sekolah atau pertemanan, tetapi juga bisa muncul dalam hubungan dengan orang tua. Empat langkah sederhana ini bisa membantumu:
            </p>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($panduanKeluarga as $i => $tips)
                <article class="rounded-2xl border border-[#e6f7f2] bg-[#f7fdfb] p-5 dark:border-emerald-900/40 dark:bg-[#142022]">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#e6f7f2] text-xs font-black text-[#2c7f68] dark:bg-emerald-950/80 dark:text-emerald-300">{{ $i + 1 }}</span>
                    <h3 class="mt-3 font-heading text-sm font-extrabold text-[#382653] sm:text-base dark:text-white">{{ $tips['judul'] }}</h3>
                    <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#5c6d69] sm:text-[13px] dark:text-slate-300">{{ $tips['isi'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="mt-10 rounded-[1.7rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-9 dark:border-purple-900/40 dark:bg-[#1A1429]" aria-labelledby="siapa-judul">
        <div class="max-w-[620px]">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#8a65bd] dark:text-purple-400">Pilihan dukungan</p>
            <h2 id="siapa-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Kamu Bisa Meminta Bantuan kepada Mereka</h2>
        </div>
        <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($pendamping as $i => $orang)
                <li>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#eee5ff] text-xs font-black text-[#7138d3] dark:bg-purple-950/60 dark:text-purple-300">{{ $i + 1 }}</span>
                    <h3 class="mt-3 font-heading text-sm font-extrabold text-[#382653] dark:text-white">{{ $orang['judul'] }}</h3>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-[#8b7d9f] dark:text-slate-300">{{ $orang['isi'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-10 rounded-[1.7rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-9 dark:border-purple-900/40 dark:bg-[#1A1429]" aria-labelledby="cara-judul">
        <div class="max-w-[620px]">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#8a65bd] dark:text-purple-400">Mulai dari cerita kecilmu</p>
            <h2 id="cara-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] dark:text-white">Bagaimana Cara Memulai di Ruang Cerita?</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                Kamu tidak harus langsung menceritakan semuanya. Mulailah dari hal yang paling nyaman.
            </p>
        </div>
        <ol class="mt-6 grid gap-5 sm:grid-cols-3">
            @foreach ($langkah as $i => $step)
                <li>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#eee5ff] text-xs font-black text-[#7138d3] dark:bg-purple-950/60 dark:text-purple-300">{{ $i + 1 }}</span>
                    <h3 class="mt-3 font-heading text-sm font-extrabold text-[#382653] dark:text-white">{{ $step['judul'] }}</h3>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-[#8b7d9f] dark:text-slate-300">{{ $step['isi'] }}</p>
                </li>
            @endforeach
        </ol>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Buka Ruang Cerita</a>
            <a href="{{ route('tentang') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-[#ddd0f3] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-purple-300 dark:hover:bg-purple-900/50">Tentang SAPA JIWA</a>
        </div>
    </section>

    <section class="mt-10 grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2" aria-label="Situasi mendesak dan kontak sekolah">
        {{-- Kartu Situasi Mendesak (Berwarna Merah Sesuai Permintaan) --}}
        <div class="relative isolate flex flex-col justify-between overflow-hidden rounded-[1.8rem] border-2 border-[#fca5a5] bg-[#fff1f0] p-6 shadow-sm transition hover:shadow-md sm:p-7 dark:border-red-800 dark:bg-[#2d1217]">
            <div aria-hidden="true" class="absolute -right-12 -top-12 -z-10 h-40 w-40 rounded-full bg-red-200/50 blur-2xl dark:bg-red-950/40"></div>
            
            <div>
                <div class="flex items-start justify-between gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fee2e2] px-3 py-1 text-xs font-black uppercase tracking-[.14em] text-[#b91c1c] shadow-xs">
                        <span class="h-2 w-2 rounded-full bg-[#dc2626] animate-pulse"></span>
                        SITUASI MENDESAK
                    </span>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#fecaca] text-[#dc2626] shadow-xs" aria-hidden="true">
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>

                <h2 class="mt-3.5 font-heading text-xl font-black leading-tight text-slate-900 sm:text-2xl dark:text-white">
                    Sedang Mengalami<br>Situasi yang Tidak Aman?
                </h2>

                <p class="mt-3 text-xs font-semibold leading-relaxed text-slate-700 sm:text-[13px] dark:text-slate-200">
                    Jika situasinya tidak aman, segera temui orang dewasa tepercaya atau petugas sekolah. Kamu juga dapat menuliskan apa yang kamu rasakan di ruang percakapan pribadi SAPA JIWA.
                </p>
            </div>

            <div class="mt-6 pt-2">
                <a href="{{ route('story') }}" 
                   class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#46237a] px-6 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-purple-950/20 transition hover:-translate-y-0.5 sm:w-auto sm:text-sm">
                    <span>Masuk ke Ruang Cerita</span>
                    <span aria-hidden="true">→</span>
                </a>
                <p class="mt-3 text-xs font-semibold text-slate-600 dark:text-slate-400">
                    *Ruang percakapan pribadi di dalam aplikasi.
                </p>
            </div>
        </div>

        {{-- Kartu Informasi Sekolah --}}
        <div class="relative isolate flex flex-col justify-between overflow-hidden rounded-[1.8rem] border border-[#eee5fb] bg-white p-6 shadow-sm sm:p-7 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <div>
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#8a65bd] dark:text-purple-400">
                    INFORMASI SEKOLAH
                </p>
                <h2 class="mt-1.5 font-heading text-lg font-extrabold leading-tight text-[#382653] sm:text-xl dark:text-white">
                    Kontak &amp; Layanan Bantuan Sekolah
                </h2>

                <div class="mt-4 space-y-3">
                    {{-- Nama Sekolah & Alamat --}}
                    <div class="flex items-start gap-3 rounded-2xl border border-[#f0e8fa] bg-[#faf6ff] p-3.5 dark:border-purple-900/30 dark:bg-[#1E1632]">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#6230b3] text-white shadow-xs">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-[#382653] dark:text-white">MTs Muhammadiyah Samarinda</p>
                            <p class="mt-0.5 text-xs font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                                Jl. A.W. Syahranie RT. 25, Kel. Air Hitam, Kec. Samarinda Ulu
                            </p>
                        </div>
                    </div>

                    {{-- Telepon dengan Logo Jelas --}}
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#f0e8fa] bg-[#faf6ff] p-3.5 dark:border-purple-900/30 dark:bg-[#1E1632]">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#059669] text-white shadow-xs">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 15.5c-1.25 0-2.45-.2-3.57-.57a1.02 1.02 0 00-1.02.24l-2.2 2.2a15.045 15.045 0 01-6.59-6.59l2.2-2.21a.96.96 0 00.25-1A11.36 11.36 0 018.5 4c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1 0 9.39 7.61 17 17 17 .55 0 1-.45 1-1v-3.5c0-.55-.45-1-1-1zM19 12h2a9 9 0 00-9-9v2a7 7 0 017 7zm-4 0h2a5 5 0 00-5-5v2a3 3 0 013 3z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#8b7d9f] dark:text-slate-400">Telepon Kantor</p>
                                <a href="tel:05414115327" class="inline-flex min-h-[44px] items-center text-sm font-black text-[#382653] hover:text-[#059669] dark:text-white dark:hover:text-emerald-300">
                                    05414115327
                                </a>
                            </div>
                        </div>
                        <a href="tel:05414115327" 
                           class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-[#d1fae5] px-4 py-2 text-xs font-black text-[#065f46] transition">
                            <span>Hubungi</span>
                            <span aria-hidden="true">📞</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-5 border-t border-[#f0e8fa] pt-4 dark:border-purple-900/40">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-[#8b7d9f] dark:text-slate-400">
                        Kerahasiaan percakapan hanya dapat dibaca olehmu.
                    </p>
                    @guest
                        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">
                            Masuk Akun
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">
                            Buka Dashboard
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="penutup-judul" class="relative isolate mt-10 overflow-hidden rounded-[1.7rem] bg-[#1b1c31] px-6 py-8 text-white sm:px-9 sm:py-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border border-violet-300/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#7a43c5]/30 blur-2xl"></div>
        <div class="relative z-10 max-w-xl">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#c9f36b]">Kamu layak didengarkan</p>
            <h2 id="penutup-judul" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Meminta bantuan bukan berarti kamu lemah.</h2>
            <p class="mt-2 text-xs font-semibold leading-relaxed text-white/70">
                Langkah kecilmu bisa menjadi awal yang baik. Berani bercerita adalah salah satu cara menjaga dirimu.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                    Buka Ruang Cerita <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/25 px-5 py-3 text-xs font-extrabold text-white transition hover:bg-white/10">Kembali ke beranda</a>
            </div>
        </div>
    </section>

    @foreach ($situasi as $item)
        <dialog id="dialog-{{ $item['slug'] }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-{{ $item['slug'] }}-judul"
                class="w-full max-w-lg rounded-[1.6rem] border border-[#eee5fb] bg-white p-6 text-[#241b3a] shadow-xl backdrop:bg-[#1b1c31]/60 dark:border-purple-900/40 dark:bg-[#1A1429] dark:text-white">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-[#ece3fa] {{ $item['frame_bg'] }} {{ $item['frame_pad'] ? 'p-1' : '' }} shadow-xs dark:border-purple-400/20">
                        <img src="{{ asset($item['gambar']) }}" 
                             alt="{{ $item['judul'] }}" 
                             class="{{ $item['img_class'] }}">
                    </span>
                    <div>
                        <span class="inline-block rounded-full {{ $item['bg'] }} px-2.5 py-0.5 text-xs font-black uppercase tracking-[.08em] {{ $item['teks'] }}">
                            {{ $item['kategori'] }}
                        </span>
                        <h2 id="dialog-{{ $item['slug'] }}-judul" class="mt-1 font-heading text-xl font-extrabold text-[#382653] dark:text-white">
                            {{ $item['judul'] }}
                        </h2>
                    </div>
                </div>
                <button type="button" data-dialog-close
                        class="inline-flex min-h-[44px] shrink-0 items-center rounded-full border border-[#e4d9f5] px-4 py-2 text-xs font-bold text-[#5f5375] transition hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup
                </button>
            </div>

            <p class="mt-4 rounded-xl {{ $item['bg'] }} px-4 py-3 text-sm font-semibold leading-relaxed text-[#3b285a] dark:text-slate-100">
                {{ $item['lanjut'] }}
            </p>

            <p class="mt-4 text-xs font-semibold leading-relaxed text-[#8b7d9f] dark:text-slate-300">
                Kamu bisa menuliskan apa yang kamu rasakan lewat Ruang Cerita, atau langsung menemui guru BK di
                ruang BK pada jam sekolah.
            </p>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Buka Ruang Cerita</a>
                <button type="button" data-dialog-close
                        class="inline-flex min-h-[44px] items-center rounded-full border border-[#e4d9f5] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup
                </button>
            </div>
        </dialog>
    @endforeach

    <x-onboarding-modal :auto-open="false" />
@endsection
