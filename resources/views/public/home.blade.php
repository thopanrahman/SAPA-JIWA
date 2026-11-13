@extends('public.layout')

@section('title', 'Beranda - SAPA JIWA')
@section('description', 'SAPA JIWA: ruang cerita siswa MTs Muhammadiyah 1 Samarinda bersama Guru BK.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-600">Pendampingan siswa</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            Ruang aman untuk menceritakan perasaan.
        </h1>
        <p class="mt-3 max-w-2xl text-base leading-relaxed text-slate-600">
            SAPA JIWA menghubungkan siswa dengan Guru Bimbingan dan Konseling (BK) di sekolah. Kamu bisa mengenali
            perasaan, menulis keluhan, lalu melanjutkannya lewat percakapan dengan Guru BK.
        </p>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('story') }}" class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                Buka Ruang Cerita
            </a>
            <a href="{{ route('kenali-perasaan') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                Kenali Perasaan
            </a>
            @guest
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Masuk akun siswa
                </a>
            @endguest
        </div>

        <p class="mt-4 text-sm text-slate-500">
            SAPA JIWA <strong>bukan layanan darurat</strong>. Jika kamu dalam bahaya, segera temui orang dewasa
            tepercaya atau petugas sekolah.
        </p>
    </section>

    <section aria-labelledby="alur" class="mt-8">
        <h2 id="alur" class="text-lg font-bold tracking-tight text-slate-900">Bagaimana alurnya</h2>
        <div class="mt-3 grid gap-4 md:grid-cols-3">
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-teal-600">1. Kenali</p>
                <h3 class="mt-1 text-base font-semibold text-slate-900">Pahami perasaanmu</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Tujuh kartu perasaan membantu kamu menamai apa yang sedang dirasakan.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-teal-600">2. Cerita</p>
                <h3 class="mt-1 text-base font-semibold text-slate-900">Tulis keluhan</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Keluhan hanya bisa dibaca kamu dan Guru BK yang berwenang.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-teal-600">3. Tindak lanjut</p>
                <h3 class="mt-1 text-base font-semibold text-slate-900">Bercakap dengan Guru BK</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Percakapan berlanjut di dalam aplikasi, dengan Guru BK yang kamu pilih.
                </p>
            </article>
        </div>
    </section>

    <section aria-labelledby="pratinjau" class="mt-8 grid gap-4 md:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 id="pratinjau" class="text-base font-semibold text-slate-900">Pesan untuk Jiwa</h2>
            <p class="mt-2 text-sm text-slate-600">
                Pengingat singkat yang bisa kamu baca kapan saja, tanpa membuka data percakapan siapa pun.
            </p>
            <a href="{{ route('messages') }}" class="mt-3 inline-block text-sm font-medium text-teal-700 hover:underline">Lihat pesan pengingat</a>
        </article>
        <article class="rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-base font-semibold text-amber-900">Butuh bantuan segera?</h2>
            <p class="mt-2 text-sm text-amber-900">
                Jangan menunggu balasan chat. Temui Guru BK atau orang dewasa tepercaya di sekolah pada jam sekolah.
            </p>
            <a href="{{ route('bantuan') }}" class="mt-3 inline-block text-sm font-semibold text-amber-900 underline">Buka halaman bantuan</a>
        </article>
    </section>
@endsection
