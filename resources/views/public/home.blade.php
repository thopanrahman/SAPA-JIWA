@extends('public.layout')

@section('title', 'Beranda - SAPA JIWA')
@section('description', 'Setiap perasaanmu berarti. SAPA JIWA adalah ruang aman untuk mengenali perasaan dan menuliskan cerita secara pribadi di MTs Muhammadiyah 1 Samarinda.')

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-5 pb-7 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:min-h-[420px] lg:px-14 lg:py-12 dark:border-purple-900/40 dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
        <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45 dark:border-purple-900/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 left-[42%] -z-10 h-52 w-52 rounded-full bg-[#d9c3ff]/35 blur-2xl dark:bg-purple-950/40"></div>
        <div class="relative z-10 grid items-center gap-6 lg:grid-cols-[.95fr_1.05fr]">
            <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[11px] font-black uppercase tracking-[.12em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Ruang aman untukmu
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.35rem] font-extrabold leading-[1.02] tracking-[-.045em] text-[#38215f] sm:text-5xl lg:text-[4.2rem] dark:text-white">
                    Setiap perasaanmu <span class="relative inline-block text-[#3f7d12] dark:text-lime-400">Berarti.<svg aria-hidden="true" viewBox="0 0 260 14" class="absolute -bottom-2 left-0 w-full text-[#5aa31a] dark:text-lime-400" fill="none"><path d="M4 9C65 2 160 2 254 8" stroke="currentColor" stroke-width="6" stroke-linecap="round"/></svg></span>
                </h1>
                <p class="mt-6 max-w-[470px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base dark:text-slate-300">
                    Tidak harus selalu kuat. Kamu selalu punya ruang untuk bercerita, memahami diri, dan mendapatkan dukungan.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#6230b3] dark:shadow-none">
                        <span>Mulai Bercerita</span><span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('kenali-perasaan') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/85 px-5 py-3 text-sm font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200 dark:hover:bg-purple-900/50">Kenali Perasaan</a>
                    <a href="#panduan-penggunaan" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/85 px-5 py-3 text-sm font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200 dark:hover:bg-purple-900/50">
                        <svg class="h-4 w-4 shrink-0 text-[#6230b3] dark:text-purple-300" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z" />
                        </svg>
                        <span>Lihat Cara Penggunaan</span>
                    </a>
                </div>
                <p class="mt-5 flex max-w-md items-start gap-2 text-xs font-semibold leading-relaxed text-[#76678e] dark:text-slate-300">
                    <span class="mt-px text-[#7a43c5] dark:text-purple-400" aria-hidden="true">✦</span>
                    <span>Ruang cerita yang nyaman dan privat. Kamu bisa mulai dari hal kecil yang sedang kamu rasakan.</span>
                </p>
            </div>
            <div class="relative mx-auto flex w-full max-w-[620px] items-end justify-center lg:min-h-[350px]">
                <div aria-hidden="true" class="absolute bottom-4 left-1/2 h-[75%] w-[82%] -translate-x-1/2 rounded-[48%_48%_22%_22%] bg-gradient-to-br from-[#d7c1ff] via-[#c9a8ff] to-[#a982ed]"></div>
                <div aria-hidden="true" class="absolute right-[10%] top-[8%] h-16 w-16 rounded-full border-[10px] border-white/50"></div>
                <span aria-hidden="true" class="absolute left-[10%] top-[22%] rotate-12 text-4xl text-[#8c57d5]">✦</span>
                <span aria-hidden="true" class="absolute right-[7%] top-[45%] -rotate-12 text-3xl text-[#a2d84a]">♥</span>
                <div class="relative overflow-hidden rounded-3xl">
                    <img src="{{ asset('assets/pages/beranda/heading/heading 1.png') }}" alt="Ilustrasi siswa MTs Muhammadiyah 1 Samarinda di SAPA JIWA" class="mx-auto h-auto w-full max-w-[560px] object-contain drop-shadow-[0_20px_45px_rgba(65,35,108,.16)] dark:brightness-95" width="594" height="420" fetchpriority="high">
                </div>
            </div>
        </div>
        <span aria-hidden="true" class="absolute -left-5 top-1/2 h-16 w-9 -translate-y-1/2 rounded-full bg-[#a66af0]/70"></span>
    </section>

    <nav aria-label="Jelajahi SAPA JIWA" class="relative z-10 mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 lg:mt-8 lg:grid-cols-4 lg:gap-5">
        <a href="{{ route('kenali-perasaan') }}" class="group flex min-h-[88px] items-center gap-3.5 rounded-2xl border border-[#eee5fb] bg-white px-5 py-4 shadow-[0_8px_24px_-18px_rgba(65,35,108,.45)] transition hover:-translate-y-1 hover:border-[#d5c0f4] hover:shadow-lg dark:border-purple-900/40 dark:bg-[#1A1429] dark:hover:border-purple-700">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#f5efff] p-1 dark:bg-[#d6caf0]"><img src="{{ asset('assets/pages/beranda/body/kenali_perasaan.png') }}" alt="Ikon menu Kenali Perasaan" class="h-full w-full object-contain mix-blend-multiply" loading="lazy"></span><span class="min-w-0 flex-1"><strong class="block text-sm font-extrabold text-[#382653] dark:text-white">Kenali Perasaan</strong><small class="mt-1 block text-xs font-semibold text-[#76698b] dark:text-slate-300">Pahami apa yang kamu rasakan</small></span><span class="text-lg text-[#a48ac8] transition group-hover:translate-x-1 dark:text-purple-400">›</span>
        </a>
        <a href="{{ route('story') }}" class="group flex min-h-[88px] items-center gap-3.5 rounded-2xl border border-[#eee5fb] bg-white px-5 py-4 shadow-[0_8px_24px_-18px_rgba(65,35,108,.45)] transition hover:-translate-y-1 hover:border-[#c9e7b3] hover:shadow-lg dark:border-purple-900/40 dark:bg-[#1A1429] dark:hover:border-purple-700">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#f1f9eb] p-1 dark:bg-[#d6caf0]"><img src="{{ asset('assets/pages/beranda/body/ruang_cerita.png') }}" alt="Ikon menu Ruang Cerita" class="h-full w-full object-contain mix-blend-multiply" loading="lazy"></span><span class="min-w-0 flex-1"><strong class="block text-sm font-extrabold text-[#382653] dark:text-white">Ruang Cerita</strong><small class="mt-1 block text-xs font-semibold text-[#76698b] dark:text-slate-300">Ceritakan apa yang terjadi</small></span><span class="text-lg text-[#a48ac8] transition group-hover:translate-x-1 dark:text-purple-400">›</span>
        </a>
        <a href="{{ route('messages') }}" class="group flex min-h-[88px] items-center gap-3.5 rounded-2xl border border-[#eee5fb] bg-white px-5 py-4 shadow-[0_8px_24px_-18px_rgba(65,35,108,.45)] transition hover:-translate-y-1 hover:border-[#f2d9a6] hover:shadow-lg dark:border-purple-900/40 dark:bg-[#1A1429] dark:hover:border-purple-700">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#f5efff] p-1 dark:bg-[#d6caf0]"><img src="{{ asset('assets/pages/beranda/body/pesan_untuk_jiwa.png') }}" alt="Ikon menu Kata Penyemangat" class="h-full w-full object-contain mix-blend-multiply" loading="lazy"></span><span class="min-w-0 flex-1"><strong class="block text-sm font-extrabold text-[#382653] dark:text-white">Kata Penyemangat</strong><small class="mt-1 block text-xs font-semibold text-[#76698b] dark:text-slate-300">Pesan positif untuk harimu</small></span><span class="text-lg text-[#a48ac8] transition group-hover:translate-x-1 dark:text-purple-400">›</span>
        </a>
        <a href="{{ route('bantuan') }}" class="group flex min-h-[88px] items-center gap-3.5 rounded-2xl border border-[#eee5fb] bg-white px-5 py-4 shadow-[0_8px_24px_-18px_rgba(65,35,108,.45)] transition hover:-translate-y-1 hover:border-[#c9e7b3] hover:shadow-lg dark:border-purple-900/40 dark:bg-[#1A1429] dark:hover:border-purple-700">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#f1f9eb] p-1 dark:bg-[#d6caf0]"><img src="{{ asset('assets/pages/beranda/body/butuh_bantuan.png') }}" alt="Ikon menu Butuh Bantuan" class="h-full w-full object-contain mix-blend-multiply" loading="lazy"></span><span class="min-w-0 flex-1"><strong class="block text-sm font-extrabold text-[#382653] dark:text-white">Butuh Bantuan?</strong><small class="mt-1 block text-xs font-semibold text-[#76698b] dark:text-slate-300">Kamu tidak sendiri</small></span><span class="text-lg text-[#a48ac8] transition group-hover:translate-x-1 dark:text-purple-400">›</span>
        </a>
    </nav>

    <x-onboarding-inline />

    <section class="mt-8 grid gap-5 sm:mt-10 lg:mt-12 lg:grid-cols-[1.08fr_.92fr]" aria-label="Tentang dan dukungan SAPA JIWA">
        <article class="relative isolate flex min-h-[220px] flex-col justify-between gap-5 overflow-hidden rounded-[1.8rem] border border-[#e5d6fb] bg-[#eee4ff] px-6 py-7 sm:flex-row sm:items-center sm:px-8 dark:border-purple-900/40 dark:bg-[#201633]">
            <div aria-hidden="true" class="absolute -right-4 -top-8 -z-10 h-48 w-48 rounded-full border-[18px] border-white/40 dark:border-purple-900/30"></div>
            <div class="relative z-10 min-w-0 flex-1">
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#7540c2] dark:text-purple-300">Ingat, ya</p>
                <h2 class="mt-2 font-heading text-xl font-extrabold leading-tight text-[#3b285a] sm:text-2xl dark:text-white">Kamu tidak harus sempurna untuk menjadi berharga.</h2>
                <p class="mt-2.5 text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">Satu langkah kecil untuk bercerita bisa menjadi awal yang baik.</p>
                <a href="{{ route('messages') }}" class="mt-4 inline-flex min-h-[44px] items-center rounded-full bg-[#382153] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#57347f] dark:bg-purple-600 dark:hover:bg-purple-500">Lihat Kata Penyemangat <span class="ml-2">→</span></a>
            </div>
            <div class="relative z-10 flex h-32 w-full shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-[#dfd0f8] bg-[#f4ecff] p-2 sm:h-36 sm:w-40 dark:border-purple-400/25 dark:bg-[#d4c6ee] dark:shadow-lg dark:shadow-purple-950/40">
                <img src="{{ asset('assets/pages/beranda/body/body bawah 1.png') }}" alt="" aria-hidden="true" class="h-full w-full object-contain mix-blend-multiply dark:brightness-95" loading="lazy">
            </div>
        </article>
        <article class="relative isolate flex min-h-[220px] flex-col justify-between gap-5 overflow-hidden rounded-[1.8rem] border border-[#eae1f8] bg-[#f4f0fb] px-6 py-7 sm:flex-row sm:items-center sm:px-8 dark:border-purple-900/40 dark:bg-[#1A1429]">
            <div class="relative z-10 min-w-0 flex-1">
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#7540c2] dark:text-purple-300">Kenali ruangmu</p>
                <h2 class="mt-2 font-heading text-xl font-extrabold leading-tight text-[#3b285a] sm:text-2xl dark:text-white">Tentang SAPA JIWA</h2>
                <p class="mt-2.5 text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">Ruang aman untuk mengenali perasaan dan menuliskan cerita secara pribadi.</p>
                <a href="{{ route('tentang') }}" class="mt-4 inline-flex min-h-[44px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d] dark:bg-purple-600 dark:hover:bg-purple-500">Pelajari Lebih Lanjut <span class="ml-2">→</span></a>
            </div>
            <div aria-hidden="true" class="absolute -bottom-10 -right-6 -z-10 h-52 w-52 rounded-full bg-[#d9c7f5]/60 dark:bg-purple-950/60"></div>
            <div class="relative z-10 flex h-32 w-full shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-[#e3d7f7] bg-[#f8f4ff] p-2 sm:h-36 sm:w-40 dark:border-purple-400/25 dark:bg-[#d4c6ee] dark:shadow-lg dark:shadow-purple-950/40">
                <img src="{{ asset('assets/pages/beranda/body/body bawah 2.png') }}" alt="" aria-hidden="true" class="h-full w-full object-contain mix-blend-multiply dark:brightness-95" loading="lazy">
            </div>
        </article>
    </section>

    <section class="mt-10 rounded-[1.7rem] border border-[#eee5fb] bg-white px-6 py-7 shadow-sm sm:px-8 dark:border-purple-900/40 dark:bg-[#1A1429]" aria-labelledby="langkah-judul">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><p class="text-xs font-black uppercase tracking-[.12em] text-[#7540c2] dark:text-purple-400">Mulai dari sini</p><h2 id="langkah-judul" class="mt-1 font-heading text-xl font-extrabold text-[#382653] sm:text-2xl dark:text-white">Pelan-pelan, satu langkah dulu.</h2></div>
            <a href="{{ route('tentang') }}" class="inline-flex min-h-[44px] items-center text-xs font-extrabold text-[#7138d3] hover:underline sm:text-sm dark:text-purple-300">Kenali SAPA JIWA →</a>
        </div>
        <div class="mt-6 grid gap-5 sm:grid-cols-3">
            <div class="flex gap-3.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#eee5ff] text-xs font-black text-[#7138d3] dark:bg-purple-950/70 dark:text-purple-300">1</span><p class="text-xs leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300"><strong class="mb-0.5 block text-[#382653] dark:text-white">Kenali perasaanmu</strong> Tidak perlu buru-buru memberi nama. Mulai dengan memahami apa yang kamu rasakan.</p></div>
            <div class="flex gap-3.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#e8f5df] text-xs font-black text-[#5b9839] dark:bg-emerald-950/70 dark:text-emerald-300">2</span><p class="text-xs leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300"><strong class="mb-0.5 block text-[#382653] dark:text-white">Ceritakan dengan nyaman</strong> Sampaikan hal yang ingin kamu bagikan melalui Ruang Cerita.</p></div>
            <div class="flex gap-3.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#fff2d9] text-xs font-black text-[#c18425] dark:bg-amber-950/70 dark:text-amber-300">3</span><p class="text-xs leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300"><strong class="mb-0.5 block text-[#382653] dark:text-white">Lanjutkan kapan saja</strong> Ceritamu tersimpan di ruang pribadimu dan bisa kamu buka kembali.</p></div>
        </div>
    </section>

    <section aria-labelledby="bantuan-beranda" class="mt-8 overflow-hidden rounded-[1.7rem] bg-[#241334] px-6 py-7 text-white sm:px-9 sm:py-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-xl">
                <p class="text-xs font-black uppercase tracking-[.12em] text-[#c9f36b]">Kalau terasa berat</p>
                <h2 id="bantuan-beranda" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Butuh bantuan sekarang?</h2>
                <p class="mt-2.5 text-xs font-semibold leading-relaxed text-white/80 sm:text-sm">
                    SAPA JIWA bukan layanan darurat dan tidak menjanjikan balasan seketika. Jika kamu dalam bahaya,
                    segera temui orang dewasa tepercaya: orang tua/wali, guru, atau Guru BK di sekolah.
                </p>
            </div>
            <a href="{{ route('bantuan') }}" class="inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                Buka halaman bantuan <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="mt-6 grid gap-3.5 sm:grid-cols-3">
            <p class="rounded-2xl bg-white/5 px-4 py-3.5 text-xs font-semibold leading-relaxed text-white/80 ring-1 ring-white/10">
                <strong class="mb-1 block text-white">Mulai dari Ruang Cerita</strong> Masuk aplikasi lalu tulis ceritamu di Ruang Cerita dan lanjutkan obrolan di menu Percakapan, atau datangi ruang BK pada jam sekolah.
            </p>
            <p class="rounded-2xl bg-white/5 px-4 py-3.5 text-xs font-semibold leading-relaxed text-white/80 ring-1 ring-white/10">
                <strong class="mb-1 block text-white">Kerahasiaan</strong> Keluhan dan percakapan hanya dapat dibaca olehmu.
            </p>
            <p class="rounded-2xl bg-white/5 px-4 py-3.5 text-xs font-semibold leading-relaxed text-white/80 ring-1 ring-white/10">
                <strong class="mb-1 block text-white">Kontak resmi sekolah</strong> Informasi bantuan resmi sedang dikonfirmasi dengan pihak sekolah.
            </p>
        </div>
    </section>
@endsection
