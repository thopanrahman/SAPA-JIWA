@extends('public.layout')

@section('title', 'Ruang Cerita - SAPA JIWA')
@section('description', 'Ruang Cerita membantumu menuliskan keluhan dan melanjutkan percakapan pribadi di SAPA JIWA.')

@php
    $alasan = [
        [
            'judul' => 'Kamu Didengar',
            'isi' => 'Kamu berhak menyampaikan perasaan dan ceritamu tanpa takut dihakimi.',
            'gambar' => 'assets/pages/ruang-cerita/body/body_bawah_1.png',
        ],
        [
            'judul' => 'Tidak Harus Sendirian',
            'isi' => 'Ada ruang tenang untuk menuangkan cerita sesuai kenyamananmu.',
            'gambar' => 'assets/pages/ruang-cerita/body/body_bawah_2.png',
        ],
        [
            'judul' => 'Mulai dari Langkah Kecil',
            'isi' => 'Kamu bisa memulai dengan cerita sederhana sesuai kenyamananmu.',
            'gambar' => 'assets/pages/ruang-cerita/body/body_bawah_3.png',
        ],
    ];

    $langkah = [
        [
            'judul' => 'Masuk ke akunmu',
            'isi' => 'Gunakan akun SAPA JIWA milikmu. Belum punya? Daftar dengan nama lengkap, email aktif, peran akun, lalu verifikasi email sebelum masuk.',
            'gambar' => 'assets/pages/ruang-cerita/body/cara/cara 1.png',
        ],
        [
            'judul' => 'Tulis ceritamu',
            'isi' => 'Cerita masuk sebagai keluhan pribadi. Tidak ada unggahan publik atau daftar cerita siswa lain.',
            'gambar' => 'assets/pages/ruang-cerita/body/cara/cara 2.png',
        ],
        [
            'judul' => 'Lanjutkan percakapan',
            'isi' => 'Setelah terkirim, ceritamu tersimpan dan bisa kamu lanjutkan kapan saja di ruang percakapan pribadi.',
            'gambar' => 'assets/pages/ruang-cerita/body/cara/cara 3.png',
        ],
    ];
@endphp

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-5 pb-8 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:px-12 lg:py-11 dark:border-purple-900/40 dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
        <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45 dark:border-purple-900/20"></div>
        <div aria-hidden="true" class="absolute -bottom-20 left-1/3 -z-10 h-48 w-48 rounded-full bg-[#d9c3ff]/40 blur-2xl dark:bg-purple-950/40"></div>
        <div class="relative z-10 grid items-center gap-6 lg:grid-cols-[1.05fr_.95fr]">
            <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[11px] font-black uppercase tracking-[.12em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Ruang pribadi untukmu
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.2rem] font-extrabold leading-[1.03] tracking-[-.045em] text-[#38215f] sm:text-5xl lg:text-[3.6rem] dark:text-white">
                    Ruang Cerita, Tempat Aman <span class="text-[#7a43c5] dark:text-purple-400">untuk Didengar.</span>
                </h1>
                <p class="mt-5 max-w-[480px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base dark:text-slate-300">
                    Kadang, bercerita adalah langkah pertama untuk merasa lebih lega. Kamu tidak harus menyimpan semuanya sendirian.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('student.complaints.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] dark:shadow-none">
                            <span>Mulai Bercerita</span><span aria-hidden="true">→</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] dark:shadow-none">
                            <span>Masuk untuk Mulai</span><span aria-hidden="true">→</span>
                        </a>
                    @endauth
                    <a href="#cara-menggunakan" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/85 px-5 py-3 text-sm font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200 dark:hover:bg-purple-900/50">Pelajari Caranya</a>
                </div>
                <p class="mt-5 flex max-w-lg items-start gap-2 text-xs font-semibold leading-relaxed text-[#76678e] dark:text-slate-300">
                    <span class="mt-px text-[#7a43c5] dark:text-purple-400" aria-hidden="true">✦</span>
                    <span>Ruang Cerita memerlukan akun terverifikasi (bukan layanan anonim). Cerita dan percakapan tersimpan secara pribadi di akunmu sendiri.</span>
                </p>
            </div>
            <div class="relative mx-auto flex w-full max-w-[560px] items-center justify-center">
                <div class="relative overflow-hidden rounded-[1.6rem] border border-[#eadfff] shadow-[0_16px_40px_-20px_rgba(91,48,151,.25)] dark:border-purple-900/40">
                    <img src="{{ asset('assets/pages/ruang-cerita/heading 3.jpg') }}" alt="Ilustrasi Ruang Cerita SAPA JIWA" class="h-auto w-full object-cover dark:brightness-95" fetchpriority="high">
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="privasi-judul" class="mt-6 rounded-[1.5rem] border border-[#e3d4fb] bg-[#faf7ff] px-5 py-5 shadow-xs sm:px-7 dark:border-purple-900/50 dark:bg-[#191329]">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-xl">
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#7540c2] dark:text-purple-300">Informasi akun &amp; privasi</p>
                <h2 id="privasi-judul" class="mt-1 font-heading text-lg font-extrabold text-[#382653] sm:text-xl dark:text-white">Hal yang Perlu Kamu Ketahui Sebelum Bercerita</h2>
                <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#5c4f73] sm:text-sm dark:text-slate-300">
                    Agar tidak salah paham antara kata “pribadi” dan “anonim”, berikut cara kerja akun dan cerita di SAPA JIWA:
                </p>
            </div>
            <div class="grid flex-1 gap-3 sm:grid-cols-3 lg:max-w-2xl">
                <div class="rounded-2xl border border-[#ece2fc] bg-white px-4 py-3.5 dark:border-purple-900/40 dark:bg-[#141022]">
                    <p class="text-xs font-extrabold text-[#382653] dark:text-white">Perlu akun &amp; verifikasi</p>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">Pendaftaran memerlukan nama lengkap, email aktif, dan verifikasi email sebelum dapat masuk.</p>
                </div>
                <div class="rounded-2xl border border-[#ece2fc] bg-white px-4 py-3.5 dark:border-purple-900/40 dark:bg-[#141022]">
                    <p class="text-xs font-extrabold text-[#382653] dark:text-white">Bukan layanan anonim</p>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">SAPA JIWA bukan layanan anonim; cerita terhubung ke akun milikmu agar riwayatnya tetap tersimpan.</p>
                </div>
                <div class="rounded-2xl border border-[#ece2fc] bg-white px-4 py-3.5 dark:border-purple-900/40 dark:bg-[#141022]">
                    <p class="text-xs font-extrabold text-[#382653] dark:text-white">Akses pribadi di akunmu</p>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">Cerita dan percakapan hanya dapat dilihat pemilik akun, tidak tampil untuk publik, dan tidak otomatis dibaca pengguna lain atau Guru BK.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-10" aria-labelledby="alasan-judul">
        <div class="max-w-[620px]">
            <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7540c2] dark:text-purple-400">Mengapa perlu bercerita</p>
            <h2 id="alasan-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Tidak Apa-Apa untuk Bercerita</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                Setiap perasaan yang kamu alami itu sah. Ruang Cerita hadir agar kamu punya tempat nyaman untuk membaginya.
            </p>
        </div>

        <div class="mt-6 grid w-full grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-5">
            @foreach ($alasan as $item)
                <article class="cerita-card-pastel flex items-center gap-3 rounded-[1.4rem] border p-3.5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:gap-3.5 sm:p-4 lg:gap-4">
                    <div class="relative flex h-16 w-16 shrink-0 items-center justify-center sm:h-20 sm:w-18 lg:h-24 lg:w-22">
                        <img src="{{ asset($item['gambar']) }}" alt="{{ $item['judul'] }}" class="h-full w-full object-contain drop-shadow-xs" loading="lazy">
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-heading text-sm font-extrabold leading-snug text-[#2b184d] dark:text-white sm:text-base">
                            {{ $item['judul'] }}
                        </h3>
                        <p class="mt-1 text-xs font-semibold leading-relaxed text-[#5c4974] dark:text-purple-200/80 sm:text-[13px]">
                            {{ $item['isi'] }}
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section id="cara-menggunakan" class="mt-10 rounded-[1.7rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-9 dark:border-purple-900/40 dark:bg-[#1A1429]" aria-labelledby="langkah-judul">
        <div class="max-w-[620px]">
            <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7540c2] dark:text-purple-400">Alur sederhana</p>
            <h2 id="langkah-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] dark:text-white">Cara Menggunakan Ruang Cerita</h2>
        </div>
        <ol class="mt-6 grid gap-5 sm:grid-cols-3">
            @foreach ($langkah as $i => $step)
                <li class="flex flex-col items-start rounded-2xl border border-[#f0e6ff] bg-[#faf8ff] p-5 transition hover:-translate-y-0.5 hover:shadow-md dark:border-purple-900/40 dark:bg-[#161224]">
                    <div class="flex w-full items-center justify-between gap-3">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl border border-[#ece4fa] bg-white p-2 shadow-xs dark:border-purple-900/50 dark:bg-[#201833]">
                            <img src="{{ asset($step['gambar']) }}" alt="Ikon {{ $step['judul'] }}" class="h-12 w-12 object-contain" loading="lazy">
                        </div>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#eee5ff] text-xs font-black text-[#7138d3] dark:bg-purple-950/70 dark:text-purple-300">{{ $i + 1 }}</span>
                    </div>
                    <h3 class="mt-4 font-heading text-base font-extrabold text-[#382653] dark:text-white">{{ $step['judul'] }}</h3>
                    <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">{{ $step['isi'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-10 grid gap-6 lg:grid-cols-[.85fr_1.15fr] lg:items-center" aria-labelledby="pratinjau-judul">
        <div>
            <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7540c2] dark:text-purple-400">Gambaran fasilitas</p>
            <h2 id="pratinjau-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Seperti Apa Ruang Percakapanmu?</h2>
            <p class="mt-3 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                Sederhana dan akrab seperti aplikasi pesan biasa, supaya kamu bisa menulis dengan tenang tanpa rasa canggung.
            </p>
            <ul class="mt-4 space-y-2.5 text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">
                <li class="flex gap-2"><span class="text-[#7a43c5] dark:text-purple-400" aria-hidden="true">✓</span> Ruang percakapan sederhana yang nyaman dipakai kapan saja.</li>
                <li class="flex gap-2"><span class="text-[#7a43c5] dark:text-purple-400" aria-hidden="true">✓</span> Tulis sesuai kecepatanmu, mulai dari hal paling ringan.</li>
                <li class="flex gap-2"><span class="text-[#7a43c5] dark:text-purple-400" aria-hidden="true">✓</span> Ceritamu tersimpan agar bisa kamu baca dan lanjutkan kembali.</li>
            </ul>
        </div>

        <div aria-hidden="true" class="overflow-hidden rounded-[1.6rem] border border-[#eee5fb] bg-white shadow-[0_18px_50px_-32px_rgba(65,35,108,.6)] dark:border-purple-900/40 dark:bg-[#1A1429]">
            <div class="flex items-center gap-3 border-b border-[#f1eafc] bg-[#faf6ff] px-4 py-3 dark:border-purple-900/40 dark:bg-[#161224]">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#6230b3] text-xs font-black text-white">RC</span>
                <span class="min-w-0">
                    <strong class="block text-xs font-extrabold text-[#382653] dark:text-white">Ruang Cerita — SAPA JIWA</strong>
                    <small class="block text-[11px] font-semibold text-[#76698b] dark:text-slate-400">Ruang pribadi · bisa dibuka kapan saja</small>
                </span>
            </div>
            <div class="space-y-3 bg-[#faf8ff] px-4 py-4 dark:bg-[#110E1B]">
                <p class="mx-auto w-fit rounded-full bg-[#eee5ff] px-3 py-1 text-[11px] font-bold text-[#7540c2] dark:bg-purple-950/70 dark:text-purple-300">Hanya kamu yang bisa melihat isi ruang ini</p>
                <div class="flex justify-end">
                    <p class="max-w-[82%] rounded-2xl rounded-br-sm bg-[#6230b3] px-3.5 py-2.5 text-xs font-semibold leading-relaxed text-white">Akhir-akhir ini aku susah fokus belajar dan bingung mau cerita ke siapa.</p>
                </div>
                <div class="flex items-end gap-2">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#6230b3] text-[9px] font-black text-white">RC</span>
                    <p class="max-w-[82%] rounded-2xl rounded-bl-sm border border-[#eee5fb] bg-white px-3.5 py-2.5 text-xs font-semibold leading-relaxed text-[#514568] dark:border-purple-900/40 dark:bg-[#1A1429] dark:text-slate-200">Ceritamu tersimpan di ruang pribadimu. Buka kembali kapan pun kamu ingin melanjutkannya.</p>
                </div>
            </div>
            <div class="border-t border-[#f1eafc] px-4 py-3 dark:border-purple-900/40">
                <p class="rounded-xl border border-dashed border-[#ddd0f3] bg-[#faf8ff] px-3 py-2 text-xs font-semibold text-[#76698b] dark:border-purple-900/50 dark:bg-[#161224] dark:text-slate-300">
                    Contoh tampilan, bukan kolom isian. Untuk mengirim cerita, lanjut ke bagian masuk di bawah.
                </p>
            </div>
        </div>
    </section>

    <section id="masuk" class="mt-10 overflow-hidden rounded-[1.7rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-9 sm:py-8 dark:border-purple-900/40 dark:bg-[#1A1429]" aria-labelledby="masuk-judul">
        <div class="grid items-center gap-8 lg:grid-cols-[1.1fr_.9fr]">
            <div>
                @guest
                    <h2 id="masuk-judul" class="font-heading text-xl font-extrabold text-[#382653] sm:text-2xl dark:text-white">Masuk ke akunmu</h2>
                    <p class="mt-2 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                        Ruang Cerita memerlukan akun SAPA JIWA yang telah terverifikasi email dan bukan layanan anonim.
                        Cerita dan percakapanmu tersimpan secara pribadi di akunmu sendiri.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Masuk</a>
                        <a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-[#ddd0f3] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-purple-200 dark:hover:bg-purple-950/60">Daftar akun</a>
                        <a href="{{ route('bantuan') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-[#ddd0f3] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-purple-200 dark:hover:bg-purple-950/60">Butuh bantuan</a>
                    </div>
                @else
                    <h2 id="masuk-judul" class="font-heading text-xl font-extrabold text-[#382653] sm:text-2xl dark:text-white">Lanjutkan ceritamu</h2>
                    <p class="mt-2 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                        Buka keluhan untuk menulis cerita baru, atau lanjutkan percakapan pribadimu yang sudah ada.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('student.complaints.create') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">Tulis cerita</a>
                        <a href="{{ route('student.conversation.show') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-[#ddd0f3] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-purple-200 dark:hover:bg-purple-950/60">Buka percakapan saya</a>
                    </div>
                @endguest
            </div>
            <div class="flex items-center justify-center">
                <img src="{{ asset('assets/pages/ruang-cerita/body/body bawah.png') }}" alt="Ilustrasi suasana Ruang Cerita" class="h-auto w-full max-w-[440px] rounded-2xl object-contain drop-shadow-sm" loading="lazy">
            </div>
        </div>
    </section>

    <section aria-labelledby="cerita-layak" class="relative isolate mt-10 overflow-hidden rounded-[1.7rem] bg-[#1b1c31] px-6 py-8 text-white sm:px-9 sm:py-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border border-violet-300/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#7a43c5]/30 blur-2xl"></div>
        <div class="relative z-10 grid gap-6 lg:grid-cols-[1.15fr_.85fr] lg:items-center">
            <div class="max-w-xl">
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#c9f36b]">Satu langkah kecil</p>
                <h2 id="cerita-layak" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Setiap cerita layak didengar.</h2>
                <p class="mt-2.5 text-xs font-semibold leading-relaxed text-white/80 sm:text-sm">
                    Jangan ragu mengambil langkah pertama. Kamu tidak harus menghadapi semuanya sendirian.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="#masuk" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                        Masuk dan mulai bercerita <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('bantuan') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/25 px-5 py-3 text-xs font-extrabold text-white transition hover:bg-white/10">Butuh Bantuan</a>
                </div>
            </div>
            <p class="rounded-2xl bg-white/5 px-4 py-4 text-xs font-semibold leading-relaxed text-white/80 ring-1 ring-white/10">
                <strong class="mb-1 block text-white">Kalau situasinya mendesak</strong>
                Perundungan, kekerasan, ancaman keselamatan, atau pikiran menyakiti diri: temui guru BK, wali kelas,
                orang tua/wali, atau orang dewasa tepercaya saat itu juga. SAPA JIWA bukan layanan darurat dan tidak
                menjanjikan balasan seketika.
            </p>
        </div>
    </section>
@endsection
