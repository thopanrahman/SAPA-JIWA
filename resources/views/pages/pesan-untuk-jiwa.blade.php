@extends('public.layout')

@section('title', 'Pesan untuk Jiwa — SAPA JIWA MTs Muhammadiyah 1 Samarinda')
@section('description', 'Kumpulan pesan positif, pengingat harian, dan motivasi diri untuk siswa MTs Muhammadiyah 1 Samarinda.')

@php
    /**
     * Route dinamis untuk tombol navigasi lintas halaman.
     */
    $routeKenali = Route::has('kenali-perasaan') ? route('kenali-perasaan') : url('kenali-perasaan');
    $routeCerita = Route::has('story') ? route('story') : (Route::has('ruang-cerita') ? route('ruang-cerita') : url('ruang-cerita'));

    /**
     * Kumpulan 6 kartu pesan positif sesuai visual 4.png & 4_.png.
     */
    $cards = [
        [
            'id' => 'diri-sendiri',
            'category' => 'Tentang Diri Sendiri',
            'title' => 'Kamu Berharga',
            'excerpt' => 'Jangan ukur nilai dirimu dari pencapaian orang lain. Kamu punya perjalanan dan keistimewaan sendiri.',
            'content' => 'Kamu tidak harus membuktikan segalanya kepada orang lain hanya untuk merasa pantas dihargai. Setiap usaha kecil yang kamu lakukan, kejujuranmu, dan kebaikan yang kamu simpan dalam hati sudah membuktikan bahwa kamu berharga. Jangan bandingkan garis awal atau garis akhirmu dengan orang lain. Kamu punya keunikan dan waktu bersinarmu sendiri.',
            'tip' => 'Ucapkan terima kasih pada dirimu sendiri sebelum beristirahat malam ini atas segala usahamu hari ini.',
            'bg_light' => 'bg-[#FEFCE8]',
            'border_light' => 'border-[#FEF08A]',
            'hover_border' => 'hover:border-[#EAB308]',
            'badge_bg' => 'bg-[#FEF9C3] dark:bg-[#713F12]/40',
            'badge_text' => 'text-[#854D0E] dark:text-[#FDE047]',
            'icon_bg' => 'bg-[#FEF08A] text-[#854D0E] dark:bg-[#713F12] dark:text-[#FEF08A]',
            'dark_card' => 'dark:bg-[#1E1B24] dark:border-[#3E3827]',
            'avatar' => 'smile',
        ],
        [
            'id' => 'percaya-diri',
            'category' => 'Tentang Percaya Diri',
            'title' => 'Berani Menjadi Diri Sendiri',
            'excerpt' => 'Kamu tidak harus sama dengan orang lain untuk menjadi istimewa. Kenali potensimu dan banggalah.',
            'content' => 'Terkadang kita merasa harus meniru orang lain agar diterima di lingkungan pertemanan. Padahal, keunikanmu itulah yang membuatmu berharga. Tidak apa-apa jika minat, bakat, atau cara berpikirmu berbeda dari yang lain. Hargai kelebihanmu dan terima kekuranganmu sebagai ruang belajar. Jadilah dirimu sendiri dengan penuh percaya diri.',
            'tip' => 'Tuliskan 1 hal baik atau kelebihan yang kamu sukai dari dirimu sendiri hari ini.',
            'bg_light' => 'bg-[#FFF7ED]',
            'border_light' => 'border-[#FED7AA]',
            'hover_border' => 'hover:border-[#F97316]',
            'badge_bg' => 'bg-[#FFEDD5] dark:bg-[#7C2D12]/40',
            'badge_text' => 'text-[#9A3412] dark:text-[#FDBA74]',
            'icon_bg' => 'bg-[#FED7AA] text-[#9A3412] dark:bg-[#7C2D12] dark:text-[#FED7AA]',
            'dark_card' => 'dark:bg-[#201A24] dark:border-[#482E25]',
            'avatar' => 'hijab',
        ],
        [
            'id' => 'kegagalan',
            'category' => 'Tentang Kegagalan',
            'title' => 'Tidak Apa-Apa untuk Gagal',
            'excerpt' => 'Kesalahan bukan akhir dari perjalanan. Kamu masih punya banyak kesempatan untuk belajar dan mencoba lagi.',
            'content' => 'Saat nilai ujian belum memuaskan atau ada kesalahan yang kamu perbuat, wajar bila timbul rasa kecewa. Namun, ingat bahwa satu kegagalan bukanlah akhir dari masa depanmu. Kegagalan memberi tahu kita bahwa ada cara yang perlu diperbaiki. Tarik napas, evaluasi dengan tenang, dan bersiaplah melangkah lagi dengan pengalaman baru.',
            'tip' => 'Ingat bahwa satu kesalahan tidak menghapus ratusan hal baik yang sudah berhasil kamu lalui.',
            'bg_light' => 'bg-[#FDF2F8]',
            'border_light' => 'border-[#FBCFE8]',
            'hover_border' => 'hover:border-[#EC4899]',
            'badge_bg' => 'bg-[#FCE7F3] dark:bg-[#831843]/40',
            'badge_text' => 'text-[#9D174D] dark:text-[#F472B6]',
            'icon_bg' => 'bg-[#FBCFE8] text-[#9D174D] dark:bg-[#831843] dark:text-[#FBCFE8]',
            'dark_card' => 'dark:bg-[#221827] dark:border-[#4B2238]',
            'avatar' => 'determined',
        ],
        [
            'id' => 'pertemanan',
            'category' => 'Tentang Pertemanan',
            'title' => 'Teman yang Baik',
            'excerpt' => 'Dikelilingi oleh teman yang saling mendukung membuat hari-hari sekolah terasa lebih menyenangkan.',
            'content' => 'Pertemanan yang sehat adalah hubungan yang membuatmu merasa aman, dihargai, dan tidak perlu berpura-pura menjadi orang lain. Jadilah teman yang suka mendengarkan dan saling menyemangati. Jika ada temanmu yang sedang sedih atau menyendiri, berikan sapaan hangat. Kebaikan kecilmu bisa menjadi penyelamat hari seseorang.',
            'tip' => 'Kirimkan pesan sapaan hangat atau berikan senyuman kepada seorang teman hari ini.',
            'bg_light' => 'bg-[#F5F3FF]',
            'border_light' => 'border-[#DDD6FE]',
            'hover_border' => 'hover:border-[#8B5CF6]',
            'badge_bg' => 'bg-[#EDE9FE] dark:bg-[#4C1D95]/40',
            'badge_text' => 'text-[#6D28D9] dark:text-[#C4B5FD]',
            'icon_bg' => 'bg-[#DDD6FE] text-[#6D28D9] dark:bg-[#4C1D95] dark:text-[#DDD6FE]',
            'dark_card' => 'dark:bg-[#1E182E] dark:border-[#382654]',
            'avatar' => 'friends',
        ],
        [
            'id' => 'kelelahan',
            'category' => 'Tentang Kelelahan',
            'title' => 'Istirahat Bukan Menyerah',
            'excerpt' => 'Merasa lelah adalah tanda bahwa kamu sudah berusaha keras. Ambil waktu sejenak untuk memulihkan energi.',
            'content' => 'Beban pelajaran, ujian, dan rutinitas harian kadang terasa menguras energi. Merasa lelah adalah hal yang sangat manusiawi. Jangan merasa bersalah saat kamu perlu rehat. Beristirahat yang cukup, tidur teratur, dan memberi waktu untuk dirimu adalah bagian penting dari perjuangan meraih masa depan yang sehat.',
            'tip' => 'Letakkan gawaimu sejenak, pejamkan mata, dan nikmati waktu hening tanpa distraksi.',
            'bg_light' => 'bg-[#F0FDF4]',
            'border_light' => 'border-[#BBF7D0]',
            'hover_border' => 'hover:border-[#22C55E]',
            'badge_bg' => 'bg-[#DCFCE7] dark:bg-[#14532D]/40',
            'badge_text' => 'text-[#166534] dark:text-[#86EFAC]',
            'icon_bg' => 'bg-[#BBF7D0] text-[#166534] dark:bg-[#14532D] dark:text-[#BBF7D0]',
            'dark_card' => 'dark:bg-[#16221D] dark:border-[#20452C]',
            'avatar' => 'rest',
        ],
        [
            'id' => 'masa-depan',
            'category' => 'Tentang Masa Depan',
            'title' => 'Langkah Kecil Tetap Berarti',
            'excerpt' => 'Setiap hari adalah kesempatan baru untuk menjadi versi dirimu yang lebih baik. Nikmati prosesnya.',
            'content' => 'Masa depan tidak perlu dipikirkan sekaligus dengan rasa cemas. Cukup fokus pada satu langkah kecil yang bisa kamu kerjakan saat ini: membaca satu halaman buku, menyelesaikan satu tugas, atau membantu orang tua di rumah. Langkah-langkah kecil yang konsisten akan membentuk hasil besar di masa depan.',
            'tip' => 'Tentukan satu target paling sederhana yang ingin kamu tuntaskan dengan riang hari ini.',
            'bg_light' => 'bg-[#F0F9FF]',
            'border_light' => 'border-[#BAE6FD]',
            'hover_border' => 'hover:border-[#0EA5E9]',
            'badge_bg' => 'bg-[#E0F2FE] dark:bg-[#0C4A6E]/40',
            'badge_text' => 'text-[#075985] dark:text-[#7DD3FC]',
            'icon_bg' => 'bg-[#BAE6FD] text-[#075985] dark:bg-[#0C4A6E] dark:text-[#BAE6FD]',
            'dark_card' => 'dark:bg-[#15202B] dark:border-[#1E3B54]',
            'avatar' => 'sprout',
        ],
    ];

    /**
     * Kumpulan kutipan motivasi harian.
     */
    $dailyQuotes = [
        [
            'quote' => 'Kamu tidak harus menjadi sempurna untuk menjadi seseorang yang berharga.',
            'sub' => 'Berikan dirimu kesempatan untuk tumbuh. Setiap langkah kecil tetap berarti.',
        ],
        [
            'quote' => 'Perasaan bukan kesalahan. Setiap sedih, cemas, dan lelah berhak untuk dipahami.',
            'sub' => 'Jangan pendam semuanya sendirian. Ada ruang aman untukmu berbagi cerita.',
        ],
        [
            'quote' => 'Meminta bantuan bukan tanda kamu lemah, melainkan bukti kamu berani merawat dirimu.',
            'sub' => 'Guru BK dan teman yang tulus selalu siap mendengarkan tanpa menghakimi.',
        ],
        [
            'quote' => 'Hari yang berat bukan berarti seluruh hidupmu berat. Besok adalah lembaran baru.',
            'sub' => 'Tarik napas panjang, pejamkan mata, dan hargai perjuanganmu hari ini.',
        ],
    ];
@endphp

@section('content')
    <div x-data="{ 
            activeModal: false,
            modalTitle: '',
            modalCategory: '',
            modalContent: '',
            modalTip: '',
            quotesList: {{ json_encode($dailyQuotes) }},
            currentQuoteIndex: 0,
            get currentQuote() {
                return this.quotesList[this.currentQuoteIndex];
            },
            nextQuote() {
                this.currentQuoteIndex = (this.currentQuoteIndex + 1) % this.quotesList.length;
            },
            openMessage(title, category, content, tip) {
                this.modalTitle = title;
                this.modalCategory = category;
                this.modalContent = content;
                this.modalTip = tip;
                this.activeModal = true;
            }
         }" 
         class="space-y-8 lg:space-y-12">

        {{-- 1. HERO SECTION --}}
        <section aria-labelledby="hero-pesan-judul"
                 class="relative isolate overflow-hidden rounded-[2rem] border border-[#EADFFF] bg-gradient-to-br from-[#F5ECFF] via-[#FAF6FF] to-[#EAE0FF] px-6 py-9 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-10 sm:py-12 lg:px-14 lg:py-14 dark:border-purple-900/40 dark:bg-gradient-to-br dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
            
            <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/50 dark:border-purple-900/20"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-[38%] -z-10 h-60 w-60 rounded-full bg-[#D9C3FF]/35 blur-3xl dark:bg-purple-950/40"></div>
            
            <span aria-hidden="true" class="pointer-events-none absolute left-6 top-8 select-none text-2xl text-[#8C57D5] dark:text-purple-400">✦</span>
            <span aria-hidden="true" class="pointer-events-none absolute right-[45%] top-6 select-none text-xl text-[#A2D84A]">♥</span>
            <span aria-hidden="true" class="pointer-events-none absolute bottom-6 left-12 select-none text-sm text-[#7138D3] dark:text-purple-400">★</span>

            <div class="relative z-10 grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                <div class="lg:col-span-7 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 rounded-full border border-purple-200 bg-white/90 px-4 py-1.5 text-xs font-bold tracking-wide text-purple-700 shadow-xs dark:border-purple-800/60 dark:bg-purple-950/70 dark:text-purple-300">
                        <span class="h-2 w-2 rounded-full bg-[#7138D3] dark:bg-purple-400"></span>
                        Ruang Penguatan Diri &amp; Motivasi Positif
                    </div>

                    <h1 id="hero-pesan-judul"
                        class="mt-4 font-heading text-3xl font-black tracking-tight text-[#2B1B49] sm:text-4xl lg:text-[3.25rem] lg:leading-[1.12] dark:text-white">
                        Kamu Berharga, <br class="hidden sm:inline">
                        <span class="text-[#7138D3] dark:text-purple-400">Lebih dari yang</span> Kamu Kira.
                    </h1>

                    <p class="mx-auto mt-4 max-w-2xl text-sm font-semibold leading-relaxed text-[#65577B] sm:text-base lg:mx-0 dark:text-slate-300">
                        Tidak semua hari harus berjalan sempurna. Ingat, kamu tetap berharga, bahkan ketika sedang merasa tidak baik-baik saja.
                    </p>

                    <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row lg:justify-start">
                        <a href="#pesan-hari-ini"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#7138D3] px-7 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-purple-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-[#5E2BB8] focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 sm:w-auto dark:bg-purple-500 dark:text-slate-950 dark:hover:bg-purple-400 dark:focus:ring-offset-[#110C1D]">
                            <span>Temukan Pesan Positif</span>
                            <span aria-hidden="true">→</span>
                        </a>
                        <a href="{{ $routeCerita }}"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-purple-200 bg-white/80 px-6 py-3.5 text-sm font-extrabold text-[#7138D3] shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:bg-white sm:w-auto dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-300 dark:hover:bg-purple-900/50">
                            <span>Buka Ruang Cerita</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative mx-auto max-w-sm sm:max-w-md lg:max-w-none">
                        <div aria-hidden="true" class="absolute -inset-2 rounded-[2.5rem] bg-gradient-to-tr from-purple-300/40 via-indigo-200/30 to-purple-400/40 blur-xl dark:from-purple-900/30 dark:to-indigo-950/30"></div>

                        <div class="relative overflow-hidden rounded-[2rem] border-4 border-white/80 bg-white shadow-xl shadow-purple-200/40 dark:border-purple-800/60 dark:bg-slate-900">
                            <img src="{{ asset('assets/shared/schoolmates-waving.jpg') }}"
                                 alt="Ilustrasi siswa dan siswi MTs Muhammadiyah 1 Samarinda tersenyum semangat dan saling mendukung"
                                 class="h-[250px] w-full object-cover object-top sm:h-[300px]"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                            <div style="display: none;" class="flex min-h-[250px] flex-col items-center justify-center bg-gradient-to-b from-purple-100/70 to-indigo-100/50 p-6 text-center dark:from-purple-950/50 dark:to-[#171228]">
                                <svg viewBox="0 0 340 220" class="h-44 w-full max-w-xs" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="170" cy="110" r="85" class="fill-purple-200/50 dark:fill-purple-900/40"/>
                                    <circle cx="120" cy="90" r="22" fill="#F6C39B"/>
                                    <path d="M98 85C98 72 108 63 120 63C132 63 142 72 142 85C136 79 128 77 120 77C112 77 104 79 98 85Z" fill="#1E293B"/>
                                    <path d="M85 180C85 145 99 128 120 128C141 128 155 145 155 180H85Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
                                    <path d="M112 128L120 142L128 128" fill="#7138D3"/>
                                    <path d="M205 95C205 75 218 63 235 63C252 63 265 75 265 95V135H205V95Z" fill="#7138D3"/>
                                    <circle cx="235" cy="93" r="20" fill="#F8CBA6"/>
                                    <path d="M195 180C195 145 211 128 235 128C259 128 275 145 275 180H195Z" fill="#8B5CF6"/>
                                </svg>
                                <span class="mt-2 text-xs font-bold text-purple-700 dark:text-purple-300">
                                    Siswa MTs Muhammadiyah 1 Samarinda
                                </span>
                            </div>

                            <div class="absolute bottom-3 left-3 flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 shadow-md backdrop-blur-xs dark:bg-purple-950/80">
                                <span class="text-sm">💜</span>
                                <span class="text-[11px] font-extrabold text-[#2B1B49] dark:text-white">SAPA JIWA</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. PESAN HARI INI & KUMPULAN PESAN POSITIF --}}
        <div id="pesan-hari-ini" class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-8">
            <section aria-labelledby="pesan-hari-ini-judul" class="lg:col-span-5 flex flex-col gap-6">
                <div class="relative overflow-hidden rounded-[2rem] border border-purple-100 bg-white p-6 shadow-sm sm:p-8 dark:border-purple-900/40 dark:bg-[#1A1429]">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-10 -bottom-10 h-44 w-44 rounded-full bg-purple-100/60 blur-2xl dark:bg-purple-950/40"></div>
                    
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#C5F36A] px-3.5 py-1 text-xs font-black tracking-wide text-[#1E3006] shadow-xs">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#1E3006]"></span>
                            Satu Pesan untuk Hari Ini
                        </span>

                        <button @click="nextQuote()"
                                type="button"
                                title="Klik untuk mengganti kutipan motivasi harian"
                                class="inline-flex items-center gap-1 rounded-full border border-purple-100 bg-purple-50/80 px-2.5 py-1 text-[11px] font-bold text-purple-700 transition hover:bg-purple-100 dark:border-purple-800/60 dark:bg-purple-950/60 dark:text-purple-300 dark:hover:bg-purple-900/50">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <span>Acak</span>
                        </button>
                    </div>

                    <div class="mt-5 text-4xl font-serif font-black text-[#7138D3] dark:text-purple-400 select-none leading-none">
                        “
                    </div>

                    <blockquote class="-mt-2 text-xl font-black leading-snug text-[#2B1B49] sm:text-2xl dark:text-white"
                                x-text="currentQuote.quote">
                        “Kamu tidak harus menjadi sempurna untuk menjadi seseorang yang berharga.”
                    </blockquote>

                    <p class="mt-3 text-sm font-semibold leading-relaxed text-[#65577B] dark:text-slate-300"
                       x-text="currentQuote.sub">
                        Berikan dirimu kesempatan untuk tumbuh. Setiap langkah kecil tetap berarti.
                    </p>

                    <div class="mt-6 flex items-center justify-between rounded-2xl bg-gradient-to-r from-purple-50 via-indigo-50/50 to-purple-50 p-4 border border-purple-100/70 dark:border-purple-900/40 dark:from-[#211936] dark:via-[#1A1429] dark:to-[#1E1632]">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#7138D3] text-white shadow-md shadow-purple-600/30">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9 10.5h.008v.008H9V10.5zm6 0h.008v.008H15V10.5z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-[#2B1B49] dark:text-white">Pesan Positif Hari Ini</p>
                                <p class="text-[11px] font-medium text-purple-700 dark:text-purple-300">Tetap semangat belajar &amp; berproses</p>
                            </div>
                        </div>

                        <span class="text-2xl" aria-hidden="true">✨</span>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-2.5 sm:grid-cols-3 lg:grid-cols-1">
                        <div class="flex items-center gap-3 rounded-xl bg-purple-50/60 p-3 border border-purple-100/50 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 text-sm font-bold dark:bg-emerald-950/60 dark:text-emerald-300">1</span>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Hargai usaha kecil yang sudah kamu lakukan</span>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-purple-50/60 p-3 border border-purple-100/50 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 text-sm font-bold dark:bg-indigo-950/60 dark:text-indigo-300">2</span>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Jangan terlalu keras kepada dirimu sendiri</span>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-purple-50/60 p-3 border border-purple-100/50 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-purple-100 text-purple-700 text-sm font-bold dark:bg-purple-950/60 dark:text-purple-300">3</span>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Berikan waktu untuk istirahat &amp; berkembang</span>
                        </div>
                    </div>
                </div>
            </section>

            <section id="pesan-positif" aria-labelledby="kumpulan-pesan-judul" class="lg:col-span-7">
                <div class="mb-5">
                    <span class="text-[11px] font-black uppercase tracking-wider text-[#7138D3] dark:text-purple-400">
                        Kumpulan Pesan Positif
                    </span>
                    <h2 id="kumpulan-pesan-judul"
                        class="mt-1 font-heading text-2xl font-black tracking-tight text-[#2B1B49] sm:text-3xl dark:text-white">
                        Pesan Kecil, Arti Besar
                    </h2>
                    <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#65577B] sm:text-sm dark:text-slate-300">
                        Pilih pesan yang ingin kamu baca. Mungkin ada kata-kata yang kamu butuhkan hari ini.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cards as $card)
                        <article @click="openMessage('{{ addslashes($card['title']) }}', '{{ addslashes($card['category']) }}', '{{ addslashes($card['content']) }}', '{{ addslashes($card['tip']) }}')"
                                 role="button"
                                 tabindex="0"
                                 @keydown.enter="openMessage('{{ addslashes($card['title']) }}', '{{ addslashes($card['category']) }}', '{{ addslashes($card['content']) }}', '{{ addslashes($card['tip']) }}')"
                                 @keydown.space.prevent="openMessage('{{ addslashes($card['title']) }}', '{{ addslashes($card['category']) }}', '{{ addslashes($card['content']) }}', '{{ addslashes($card['tip']) }}')"
                                 class="group relative flex flex-col justify-between cursor-pointer rounded-2xl border {{ $card['border_light'] }} {{ $card['bg_light'] }} {{ $card['dark_card'] }} p-5 shadow-xs transition-all duration-200 hover:-translate-y-1 {{ $card['hover_border'] }} hover:shadow-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                            
                            <div>
                                <div class="mb-3.5 flex items-center justify-between">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $card['icon_bg'] }} shadow-xs transition-transform group-hover:scale-105">
                                        @if ($card['avatar'] === 'smile')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                            </svg>
                                        @elseif ($card['avatar'] === 'hijab')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                            </svg>
                                        @elseif ($card['avatar'] === 'determined')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.504-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.004-9V4.875c0-.621-.504-1.125-1.125-1.125H9.625c-.621 0-1.125.504-1.125 1.125V6m6.75 0h2.25a2.25 2.25 0 012.25 2.25v1.5a4.5 4.5 0 01-4.5 4.5h-.75M8.25 6H6a2.25 2.25 0 00-2.25 2.25v1.5a4.5 4.5 0 004.5 4.5h.75" />
                                            </svg>
                                        @elseif ($card['avatar'] === 'friends')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.715m12 0a5.97 5.97 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                            </svg>
                                        @elseif ($card['avatar'] === 'rest')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                                            </svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                                            </svg>
                                        @endif
                                    </div>

                                    <span class="inline-block rounded-md {{ $card['badge_bg'] }} {{ $card['badge_text'] }} px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider">
                                        {{ $card['category'] }}
                                    </span>
                                </div>

                                <h3 class="font-heading text-base font-extrabold text-[#2B1B49] dark:text-white">
                                    {{ $card['title'] }}
                                </h3>

                                <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#65577B] dark:text-slate-300 line-clamp-2">
                                    {{ $card['excerpt'] }}
                                </p>
                            </div>

                            <div class="mt-4 flex items-center gap-1 text-[11px] font-extrabold text-[#7138D3] dark:text-purple-400">
                                <span>Baca selengkapnya</span>
                                <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- 3. LUANGKAN WAKTU UNTUK DIRIMU --}}
        <section aria-labelledby="refleksi-judul"
                 class="relative overflow-hidden rounded-[2rem] border border-purple-100 bg-white p-6 shadow-sm sm:p-9 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                <div class="lg:col-span-4 flex justify-center">
                    <div class="relative flex items-center justify-center rounded-3xl bg-gradient-to-b from-purple-50 to-indigo-50/50 p-6 dark:from-purple-950/40 dark:to-[#161224] w-full max-w-xs">
                        <svg viewBox="0 0 200 180" class="h-40 w-40 text-purple-600" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="100" cy="90" r="75" class="fill-purple-200/40 dark:fill-purple-900/30" />
                            <rect x="50" y="142" width="100" height="12" rx="3" fill="#C5F36A" />
                            <rect x="55" y="132" width="90" height="10" rx="2" fill="#7138D3" />
                            <rect x="62" y="124" width="76" height="8" rx="2" fill="#F87171" />
                            <circle cx="100" cy="55" r="16" fill="#F6C39B"/>
                            <path d="M84 52C84 42 91 35 100 35C109 35 116 42 116 52C112 47 106 45 100 45C94 45 88 47 84 52Z" fill="#1E293B"/>
                            <path d="M75 118C75 90 85 75 100 75C115 75 125 90 125 118H75Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
                            <path d="M94 75L100 86L106 75" fill="#7138D3"/>
                            <path d="M72 100L100 108L128 100L125 122L100 126L75 122Z" fill="#3B82F6"/>
                            <path d="M100 108V126" stroke="#FFFFFF" stroke-width="2"/>
                            <path d="M145 142C145 130 155 125 158 122C160 128 158 138 150 142Z" fill="#22C55E"/>
                        </svg>
                        <div class="absolute -bottom-2 -right-2 rounded-full bg-[#C5F36A] px-3 py-1 text-[10px] font-black text-[#1E3006] shadow-sm">
                            Jeda Sejenak 🌱
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-8">
                    <div class="mb-5">
                        <span class="text-[11px] font-black uppercase tracking-wider text-[#7138D3] dark:text-purple-400">
                            Bagian Refleksi Positif
                        </span>
                        <h2 id="refleksi-judul" class="mt-1 font-heading text-2xl font-black tracking-tight text-[#2B1B49] sm:text-3xl dark:text-white">
                            Luangkan Waktu untuk Dirimu
                        </h2>
                        <p class="mt-1 text-xs font-semibold leading-relaxed text-[#65577B] sm:text-sm dark:text-slate-300">
                            Tiga kebiasaan kecil untuk menjaga kesehatan mental dan ketenangan hatimu setiap hari:
                        </p>
                    </div>

                    <div class="space-y-3.5">
                        <div class="flex items-start gap-3.5 rounded-2xl bg-purple-50/50 p-4 border border-purple-100/60 transition hover:border-purple-200 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-500 font-black text-white shadow-xs text-xs">
                                ✓ 1
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#2B1B49] dark:text-white">Hargai usaha kecil yang sudah kamu lakukan</h3>
                                <p class="mt-0.5 text-xs font-medium leading-relaxed text-[#65577B] dark:text-slate-300">
                                    Setiap hal yang berhasil kamu lewati hari ini, sekecil apapun itu kelihatannya, adalah bukti ketangguhan dan usahamu yang nyata.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 rounded-2xl bg-purple-50/50 p-4 border border-purple-100/60 transition hover:border-purple-200 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-500 font-black text-white shadow-xs text-xs">
                                ✓ 2
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#2B1B49] dark:text-white">Jangan terlalu keras kepada dirimu sendiri</h3>
                                <p class="mt-0.5 text-xs font-medium leading-relaxed text-[#65577B] dark:text-slate-300">
                                    Bicaralah pada dirimu dengan nada yang ramah dan lembut, sebagaimana kamu menyemangati sahabat karibmu saat ia sedang kesulitan.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 rounded-2xl bg-purple-50/50 p-4 border border-purple-100/60 transition hover:border-purple-200 dark:border-purple-900/30 dark:bg-purple-950/30">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#7138D3] font-black text-white shadow-xs text-xs">
                                ✓ 3
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#2B1B49] dark:text-white">Berikan waktu untuk beristirahat dan berkembang</h3>
                                <p class="mt-0.5 text-xs font-medium leading-relaxed text-[#65577B] dark:text-slate-300">
                                    Pertumbuhan butuh waktu dan kesabaran. Istirahat yang cukup adalah bagian penting agar pikiranmu kembali segar dan siap belajar.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. PESAN PENUTUP & CTA --}}
        <section aria-labelledby="banner-penutup-judul"
                 class="relative overflow-hidden rounded-[2rem] border border-[#D9C4FA] bg-gradient-to-r from-[#EDE3FC] via-[#F4EEFF] to-[#E8DCFF] p-6 sm:p-9 lg:p-10 shadow-sm dark:border-purple-800/50 dark:bg-gradient-to-r dark:from-[#211A38] dark:via-[#1B152F] dark:to-[#171228]">
            
            <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/40 blur-2xl dark:bg-purple-900/20"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-12 h-48 w-48 rounded-full bg-indigo-200/30 blur-2xl dark:bg-indigo-950/30"></div>

            <div class="relative z-10 grid items-center gap-6 lg:grid-cols-12">
                <div class="lg:col-span-8 text-center sm:text-left">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3.5 py-1 text-xs font-black text-[#7138D3] shadow-xs dark:bg-purple-950/80 dark:text-purple-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#7138D3] dark:bg-purple-400"></span>
                        Pesan Penutup
                    </span>

                    <h2 id="banner-penutup-judul"
                        class="mt-3 font-heading text-2xl font-black tracking-tight text-[#2B1B49] sm:text-3xl lg:text-[2rem] lg:leading-tight dark:text-white">
                        Perjalananmu Masih Panjang, <br class="hidden sm:inline">
                        dan Kamu Tidak Sendirian.
                    </h2>

                    <p class="mt-2 text-xs font-semibold leading-relaxed text-[#65577B] sm:text-sm max-w-xl dark:text-slate-300">
                        Ketika hari terasa berat, kamu boleh mencari dukungan. Ada Guru BK dan orang-orang yang siap mendengarkan serta membantumu menemukan jalan keluar.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center justify-center sm:justify-start gap-3">
                        <a href="{{ $routeKenali }}"
                           class="inline-flex items-center justify-center gap-2 rounded-full bg-[#7138D3] px-6 py-3 text-xs font-black text-white shadow-md shadow-purple-600/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-[#5E2BB8] focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <span>Kenali Perasaanku</span>
                            <span aria-hidden="true">→</span>
                        </a>

                        <a href="{{ $routeCerita }}"
                           class="inline-flex items-center justify-center gap-2 rounded-full border-2 border-[#7138D3] bg-white px-6 py-3 text-xs font-black text-[#7138D3] shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:bg-purple-50 focus:outline-none focus:ring-2 focus:ring-purple-500 dark:border-purple-400 dark:bg-transparent dark:text-purple-300 dark:hover:bg-purple-950/60">
                            <span>Mulai Bercerita</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-4 flex justify-center">
                    <div class="relative flex items-center justify-center">
                        <div class="flex items-center gap-2 rounded-2xl bg-white/70 p-4 shadow-md backdrop-blur-xs border border-white/80 dark:border-purple-900/40 dark:bg-purple-950/50">
                            <span class="text-3xl select-none" aria-hidden="true">🙋‍♂️</span>
                            <span class="text-3xl select-none" aria-hidden="true">🧕</span>
                            <div class="ml-2 text-left">
                                <p class="text-xs font-extrabold text-[#2B1B49] dark:text-white">Kamu Berharga!</p>
                                <p class="text-[10px] font-medium text-purple-700 dark:text-purple-300">SAPA JIWA selalu ada untukmu</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Komponen Modal Interaktif --}}
        <x-pesan.pesan-modal />

    </div>
@endsection
