@extends('public.layout')

@section('title', 'Pesan untuk Jiwa - SAPA JIWA')
@section('description', 'Pengingat singkat untuk siswa. Halaman statis tanpa data pribadi Guru BK maupun siswa.')

@php
    // Halaman ini sengaja statis: tidak ada query ke motivational_messages.
    // Tabel tersebut belum memiliki penanda publikasi, sehingga isinya
    // (termasuk penulis dan pesan dari Guru BK) tidak boleh ditampilkan di sini.
    $messages = [
        ['judul' => 'Kamu tidak harus selesai hari ini', 'isi' => 'Cukup satu langkah kecil yang jujur. Sisanya bisa menyusul.'],
        ['judul' => 'Perasaan bukan kesalahan', 'isi' => 'Sedih, marah, atau cemas adalah tanda ada hal yang perlu diperhatikan, bukan tanda kamu lemah.'],
        ['judul' => 'Minta bantuan itu keterampilan', 'isi' => 'Menemui Guru BK bukan berarti gagal mengurus diri sendiri.'],
        ['judul' => 'Cerita yang dipendam jadi lebih berat', 'isi' => 'Menuliskan atau menceritakannya pada orang yang tepat sering membuat beban terasa lebih ringan.'],
        ['judul' => 'Istirahat juga bagian dari belajar', 'isi' => 'Tubuh dan pikiran butuh jeda agar bisa bekerja kembali.'],
        ['judul' => 'Kamu boleh memulai dari hal kecil', 'isi' => 'Minum air, tarik napas, lalu tentukan satu hal yang bisa dilakukan hari ini.'],
    ];
@endphp

@section('content')
    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Pesan untuk Jiwa</h1>
        <p class="mt-2 text-slate-600">
            Pengingat singkat yang bisa dibaca kapan saja. Halaman ini bersifat umum: tidak menampilkan pesan
            pribadi, nama siswa, maupun data Guru BK.
        </p>
    </header>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        @foreach ($messages as $message)
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">{{ $message['judul'] }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $message['isi'] }}</p>
            </article>
        @endforeach
    </div>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6">
        <h2 class="text-base font-semibold text-slate-900">Pesan khusus dari Guru BK</h2>
        <p class="mt-2 text-sm text-slate-600">
            Pesan yang dibuat Guru BK untuk kelasmu saat ini hanya dapat dibaca setelah masuk ke akun siswa pada
            menu <strong>Motivasi</strong>. Pesan tersebut tidak ditampilkan di halaman publik ini.
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
            @auth
                @if (auth()->user()->isStudent())
                    <a href="{{ route('student.motivations.index') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                        Buka motivasi saya
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                    Masuk untuk membaca motivasi
                </a>
            @endauth
            <a href="{{ route('bantuan') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                Butuh bantuan
            </a>
        </div>
    </section>
@endsection
