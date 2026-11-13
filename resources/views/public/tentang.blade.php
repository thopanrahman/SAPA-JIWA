@extends('public.layout')

@section('title', 'Tentang Kami - SAPA JIWA')
@section('description', 'Tentang SAPA JIWA, batas layanan, dan cara data siswa dikelola di MTs Muhammadiyah 1 Samarinda.')

@section('content')
    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Tentang Kami</h1>
        <p class="mt-2 text-slate-600">
            SAPA JIWA adalah website pendampingan dan komunikasi konseling siswa dengan Guru Bimbingan dan Konseling
            (BK) di MTs Muhammadiyah 1 Samarinda.
        </p>
    </header>

    <section class="mt-6 grid gap-4 md:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Tujuan</h2>
            <p class="mt-2 text-sm text-slate-600">
                Memberi jalan yang lebih mudah bagi siswa untuk menyampaikan keluhan, lalu melanjutkannya bersama
                Guru BK melalui percakapan di dalam aplikasi.
            </p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Untuk siapa</h2>
            <p class="mt-2 text-sm text-slate-600">
                Siswa terdaftar di roster sekolah, Guru BK, dan Pengelola Sistem. Akun siswa dibuat melalui
                pendaftaran dengan NIS dan kode aktivasi kelas.
            </p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Batas layanan</h2>
            <p class="mt-2 text-sm text-slate-600">
                SAPA JIWA bukan layanan darurat dan tidak menggantikan konseling tatap muka. Dalam keadaan mendesak,
                temui Guru BK atau orang dewasa tepercaya di sekolah.
            </p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Privasi</h2>
            <p class="mt-2 text-sm text-slate-600">
                Keluhan dan percakapan hanya dapat dibaca siswa yang bersangkutan dan Guru BK yang berwenang.
                Perubahan data penting dicatat pada audit log yang tidak dapat diubah atau dihapus.
            </p>
        </article>
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-900">Kontak resmi</h2>
        <p class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            Informasi bantuan resmi sedang dikonfirmasi dengan pihak sekolah.
        </p>
        <p class="mt-3 text-sm text-slate-600">
            Silakan hubungi kantor sekolah atau Guru BK secara langsung pada jam sekolah. Halaman ini tidak memuat
            nomor telepon, email, atau kontak darurat yang belum diverifikasi.
        </p>
    </section>

    <section class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('story') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">Ruang Cerita</a>
        <a href="{{ route('bantuan') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Butuh Bantuan</a>
        @guest
            <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Masuk</a>
        @endguest
    </section>
@endsection
