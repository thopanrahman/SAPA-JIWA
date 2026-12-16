@extends('public.layout')

@section('title', 'Pesan untuk Jiwa - SAPA JIWA')
@section('description', 'Pengingat singkat untuk siswa. Halaman statis tanpa data pribadi pengguna.')

@php
    // Pesan bawaan sistem dan pesan motivasi tambahan (hanya isi pesan & label
    // generik, tanpa nama/email penulis maupun data pribadi apa pun).
    $counselorMotivations = $counselorMotivations ?? collect();

    $messages = [
        ['slug' => 'selesai-hari-ini', 'kategori' => 'Tentang proses', 'judul' => 'Kamu tidak harus selesai hari ini', 'isi' => 'Cukup satu langkah kecil yang jujur. Sisanya bisa menyusul.', 'bg' => 'bg-[#f2e8ff]', 'teks' => 'text-[#7540c2]'],
        ['slug' => 'perasaan-bukan-kesalahan', 'kategori' => 'Tentang perasaan', 'judul' => 'Perasaan bukan kesalahan', 'isi' => 'Sedih, marah, atau cemas adalah tanda ada hal yang perlu diperhatikan, bukan tanda kamu lemah.', 'bg' => 'bg-[#e9f1ff]', 'teks' => 'text-[#3f6bb0]'],
        ['slug' => 'minta-bantuan', 'kategori' => 'Tentang bantuan', 'judul' => 'Minta bantuan itu keterampilan', 'isi' => 'Menemui Guru BK bukan berarti gagal mengurus diri sendiri.', 'bg' => 'bg-[#eaf6dd]', 'teks' => 'text-[#5b9839]'],
        ['slug' => 'cerita-dipendam', 'kategori' => 'Tentang cerita', 'judul' => 'Cerita yang dipendam jadi lebih berat', 'isi' => 'Menuliskan atau menceritakannya pada orang yang tepat sering membuat beban terasa lebih ringan.', 'bg' => 'bg-[#fff0e2]', 'teks' => 'text-[#a9692c]'],
        ['slug' => 'istirahat', 'kategori' => 'Tentang istirahat', 'judul' => 'Istirahat juga bagian dari belajar', 'isi' => 'Tubuh dan pikiran butuh jeda agar bisa bekerja kembali.', 'bg' => 'bg-[#e6f7f2]', 'teks' => 'text-[#2c7f68]'],
        ['slug' => 'mulai-kecil', 'kategori' => 'Tentang langkah', 'judul' => 'Kamu boleh memulai dari hal kecil', 'isi' => 'Minum air, tarik napas, lalu tentukan satu hal yang bisa dilakukan hari ini.', 'bg' => 'bg-[#eef0ff]', 'teks' => 'text-[#4a56a8]'],
        ['slug' => 'keluarga-orang-tua', 'kategori' => 'Tentang keluarga', 'judul' => 'Beda pendapat dengan orang tua itu wajar', 'isi' => 'Tidak selalu mudah langsung saling memahami di rumah. Kamu boleh menyampaikan perasaanmu pelan-pelan saat suasana tenang, atau bercerita pada Guru BK bila bingung memulainya.', 'bg' => 'bg-[#fff8dc]', 'teks' => 'text-[#a9821f]'],
    ];
@endphp

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-6 pb-8 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:px-12 lg:py-11 dark:border-purple-900/40 dark:bg-gradient-to-br dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
        <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45 dark:border-purple-900/20"></div>
        <div aria-hidden="true" class="absolute -bottom-20 left-1/3 -z-10 h-48 w-48 rounded-full bg-[#d9c3ff]/40 blur-2xl dark:bg-purple-950/40"></div>
        <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.05fr_.95fr] lg:gap-10">
            <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[10px] font-black uppercase tracking-[.13em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Pesan positif untukmu
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.3rem] font-extrabold leading-[1] tracking-[-.05em] text-[#38215f] sm:text-5xl lg:text-[3.6rem] dark:text-white">
                    Kamu Berharga, Lebih dari yang <span class="text-[#7a43c5] dark:text-purple-400">Kamu Kira.</span>
                </h1>
                <p class="mt-5 max-w-[480px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base dark:text-slate-300">
                    Tidak semua hari harus berjalan sempurna. Kamu tetap berharga, bahkan ketika sedang merasa tidak baik-baik saja.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#pesan-hari-ini" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-xs font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] dark:shadow-none">
                        <span>Temukan Pesan Positif</span><span aria-hidden="true">↓</span>
                    </a>
                    <a href="{{ route('kenali-perasaan') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/80 px-5 py-3 text-xs font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-300 dark:hover:bg-purple-900/50">Kenali Perasaan</a>
                </div>
            </div>
            <div class="relative mx-auto flex w-full max-w-[560px] items-center justify-center">
                <div class="relative overflow-hidden rounded-[1.6rem] border border-[#eadfff] shadow-[0_16px_40px_-20px_rgba(91,48,151,.25)] dark:border-purple-900/40">
                    <img src="{{ asset('assets/pages/pesan-untuk-jiwa/heading 4.jpg') }}" alt="Ilustrasi Pesan untuk Jiwa SAPA JIWA" class="h-auto w-full object-cover" width="1340" height="735" fetchpriority="high">
                </div>
            </div>
        </div>
    </section>

    <section id="pesan-hari-ini" class="mt-10" aria-labelledby="hari-ini-judul">
        <div class="max-w-[620px]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd] dark:text-purple-400">Pesan hari ini</p>
            <h2 id="hari-ini-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Satu Pesan untuk Hari Ini</h2>
        </div>

        <figure class="relative isolate mt-5 overflow-hidden rounded-[1.7rem] border border-[#eadfff] bg-white px-6 py-8 shadow-[0_16px_50px_-38px_rgba(65,35,108,.6)] sm:px-9 sm:py-9 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <div aria-hidden="true" class="absolute -bottom-16 -right-10 -z-10 h-52 w-52 rounded-full bg-[#eee4ff] dark:bg-purple-950/40"></div>
            <span aria-hidden="true" class="absolute right-6 top-4 select-none font-heading text-6xl leading-none text-[#e6d6fb] sm:text-7xl dark:text-purple-950/60">”</span>
            <div class="relative z-10 flex flex-col-reverse items-center justify-between gap-6 sm:flex-row sm:gap-8">
                <div class="max-w-[580px]">
                    <blockquote class="font-heading text-xl font-extrabold leading-snug text-[#38215f] sm:text-2xl lg:text-[1.75rem] dark:text-white">
                        Kamu tidak harus menjadi sempurna untuk menjadi seseorang yang berharga.
                    </blockquote>
                    <figcaption class="mt-3 text-xs font-semibold leading-relaxed text-[#8b7d9f] sm:text-sm dark:text-slate-300">
                        Berikan dirimu kesempatan untuk tumbuh. Setiap langkah kecil tetap berarti.
                    </figcaption>
                </div>
                <div class="flex shrink-0 items-center justify-center">
                    <img src="{{ asset('assets/pages/pesan-untuk-jiwa/body/body_bawah_1.png') }}" alt="Ilustrasi pesan positif" class="h-32 w-auto object-contain sm:h-36 md:h-44" loading="lazy">
                </div>
            </div>
        </figure>
    </section>

    <section class="mt-10" aria-labelledby="kumpulan-judul">
        <div class="max-w-[620px]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd] dark:text-purple-400">Kumpulan pesan positif</p>
            <h2 id="kumpulan-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Pesan Kecil, Arti Besar</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">
                Pilih pesan yang ingin kamu baca. Mungkin ada kata-kata yang kamu butuhkan hari ini.
            </p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($counselorMotivations as $motiv)
                <button type="button"
                        data-dialog-target="dialog-motiv-{{ $motiv->motivation_id }}"
                        aria-haspopup="dialog"
                        class="group flex flex-col rounded-[1.4rem] border border-[#eee5fb] bg-white p-5 text-left shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition hover:-translate-y-1 hover:border-[#d5c0f4] hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-900/40 dark:bg-[#1A1429]">
                    <span class="inline-block self-start rounded-full bg-[#f2e8ff] px-3 py-1 text-[10px] font-black uppercase tracking-[.12em] text-[#7540c2]">
                        {{ $motiv->source_type === 'system' ? 'Pesan SAPA JIWA' : 'Pesan Motivasi' }}
                    </span>
                    <span class="mt-3 line-clamp-3 block text-sm font-bold leading-relaxed text-[#382653] dark:text-white">{{ $motiv->content }}</span>
                    <span class="mt-auto pt-4 block text-[10px] font-extrabold uppercase tracking-[.1em] text-[#7540c2] group-hover:underline dark:text-purple-400">Baca selengkapnya →</span>
                </button>
            @endforeach

            @foreach ($messages as $message)
                <button type="button"
                        data-dialog-target="dialog-{{ $message['slug'] }}"
                        aria-haspopup="dialog"
                        class="group flex flex-col rounded-[1.4rem] border border-[#eee5fb] bg-white p-5 text-left shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition hover:-translate-y-1 hover:border-[#d5c0f4] hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-900/40 dark:bg-[#1A1429]">
                    <span class="inline-block self-start rounded-full {{ $message['bg'] }} px-3 py-1 text-[10px] font-black uppercase tracking-[.12em] {{ $message['teks'] }}">{{ $message['kategori'] }}</span>
                    <span class="mt-3 block font-heading text-base font-extrabold leading-snug text-[#382653] dark:text-white">{{ $message['judul'] }}</span>
                    <span class="mt-1.5 block text-xs font-semibold leading-relaxed text-[#8b7d9f] dark:text-slate-300">{{ $message['isi'] }}</span>
                    <span class="mt-auto pt-4 block text-[10px] font-extrabold uppercase tracking-[.1em] text-[#7540c2] group-hover:underline dark:text-purple-400">Baca selengkapnya →</span>
                </button>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="perjalanan-judul" class="relative isolate mt-10 overflow-hidden rounded-[1.7rem] bg-[#1b1c31] px-6 py-8 text-white sm:px-9 sm:py-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border border-violet-300/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#7a43c5]/30 blur-2xl"></div>
        <div class="relative z-10 grid gap-8 lg:grid-cols-[1.1fr_.9fr] lg:items-center">
            <div class="max-w-xl">
                <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#c9f36b]">Kamu tidak sendirian</p>
                <h2 id="perjalanan-judul" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Perjalananmu masih panjang, dan kamu tidak sendirian.</h2>
                <p class="mt-2 text-xs font-semibold leading-relaxed text-white/70">
                    Ketika hari terasa berat, kamu boleh mencari dukungan. Ada orang-orang yang siap mendengarkan dan membantumu.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('kenali-perasaan') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                        Kenali perasaanku <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/25 px-5 py-3 text-xs font-extrabold text-white transition hover:bg-white/10">Mulai bercerita</a>
                </div>
            </div>
            <div class="flex items-center justify-center lg:justify-end">
                <img src="{{ asset('assets/pages/pesan-untuk-jiwa/body/body bawah_kenali_perasaan.png') }}" 
                     alt="Ilustrasi kenali perasaan dan dukungan" 
                     class="h-auto w-full max-w-[460px] rounded-2xl object-contain drop-shadow-md" 
                     loading="lazy">
            </div>
        </div>
    </section>

    @foreach ($counselorMotivations as $motiv)
        <dialog id="dialog-motiv-{{ $motiv->motivation_id }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-motiv-{{ $motiv->motivation_id }}-judul"
                class="w-full max-w-lg rounded-[1.6rem] border border-[#eee5fb] bg-white p-6 text-[#241b3a] shadow-xl backdrop:bg-[#1b1c31]/60 dark:border-purple-900/40 dark:bg-[#1A1429] dark:text-white">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="inline-block rounded-full bg-[#f2e8ff] px-3 py-1 text-[10px] font-black uppercase tracking-[.12em] text-[#7540c2]">
                        {{ $motiv->source_type === 'system' ? 'Pesan SAPA JIWA' : 'Pesan Motivasi' }}
                    </span>
                    <h2 id="dialog-motiv-{{ $motiv->motivation_id }}-judul" class="mt-2 font-heading text-xl font-extrabold text-[#382653] dark:text-white">
                        Pesan Motivasi untuk Kamu
                    </h2>
                </div>
                <button type="button" data-dialog-close
                        class="shrink-0 rounded-full border border-[#e4d9f5] px-3 py-1.5 text-xs font-bold text-[#5f5375] transition hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup
                </button>
            </div>

            <p class="mt-4 whitespace-pre-line rounded-xl bg-[#f2e8ff] px-4 py-3 text-sm font-semibold leading-relaxed text-[#3b285a]">{{ $motiv->content }}</p>

            <p class="mt-4 text-xs font-semibold italic leading-relaxed text-[#8b7d9f] dark:text-purple-300/70">
                Pesan dari SAPA JIWA MTs Muhammadiyah 1 Samarinda untuk kamu.
            </p>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('story') }}" class="rounded-full bg-[#6230b3] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Buka Ruang Cerita</a>
                <button type="button" data-dialog-close
                        class="rounded-full border border-[#e4d9f5] px-4 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup &amp; pahami
                </button>
            </div>
        </dialog>
    @endforeach

    @foreach ($messages as $message)
        <dialog id="dialog-{{ $message['slug'] }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-{{ $message['slug'] }}-judul"
                class="w-full max-w-lg rounded-[1.6rem] border border-[#eee5fb] bg-white p-6 text-[#241b3a] shadow-xl backdrop:bg-[#1b1c31]/60 dark:border-purple-900/40 dark:bg-[#1A1429] dark:text-white">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="inline-block rounded-full {{ $message['bg'] }} px-3 py-1 text-[10px] font-black uppercase tracking-[.12em] {{ $message['teks'] }}">{{ $message['kategori'] }}</span>
                    <h2 id="dialog-{{ $message['slug'] }}-judul" class="mt-2 font-heading text-xl font-extrabold text-[#382653] dark:text-white">{{ $message['judul'] }}</h2>
                </div>
                <button type="button" data-dialog-close
                        class="shrink-0 rounded-full border border-[#e4d9f5] px-3 py-1.5 text-xs font-bold text-[#5f5375] transition hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup
                </button>
            </div>

            <p class="mt-4 rounded-xl {{ $message['bg'] }} px-4 py-3 text-sm font-semibold leading-relaxed text-[#3b285a]">{{ $message['isi'] }}</p>

            <p class="mt-4 text-xs font-semibold italic leading-relaxed text-[#8b7d9f] dark:text-purple-300/70">
                Pesan dari SAPA JIWA MTs Muhammadiyah 1 Samarinda untuk kamu.
            </p>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('story') }}" class="rounded-full bg-[#6230b3] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Buka Ruang Cerita</a>
                <button type="button" data-dialog-close
                        class="rounded-full border border-[#e4d9f5] px-4 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup &amp; pahami
                </button>
            </div>
        </dialog>
    @endforeach
@endsection
