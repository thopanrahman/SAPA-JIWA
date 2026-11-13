@extends('public.layout')

@section('title', 'Ruang Cerita - SAPA JIWA')
@section('description', 'Ruang Cerita menghubungkan siswa dengan Guru BK melalui keluhan dan percakapan di SAPA JIWA.')

@section('content')
    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Ruang Cerita</h1>
        <p class="mt-2 text-slate-600">
            Ruang Cerita bukan kolom publik. Cerita yang kamu tulis masuk sebagai keluhan pribadi dan hanya bisa
            dibaca olehmu serta Guru BK yang berwenang.
        </p>
    </header>

    <section class="mt-6 grid gap-4 md:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Pribadi</h2>
            <p class="mt-2 text-sm text-slate-600">
                Tidak ada unggahan publik, komentar, atau daftar cerita siswa lain di halaman ini.
            </p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Terhubung Guru BK</h2>
            <p class="mt-2 text-sm text-slate-600">
                Setelah keluhan pertama terkirim, percakapan tetap tersimpan dan bisa dilanjutkan dengan Guru BK.
            </p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Sesuai kebutuhan</h2>
            <p class="mt-2 text-sm text-slate-600">
                Kamu dapat memilih atau mengganti Guru BK yang menangani percakapanmu.
            </p>
        </article>
    </section>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        @guest
            <h2 class="text-lg font-bold text-slate-900">Masuk dengan akun siswa</h2>
            <p class="mt-2 text-sm text-slate-600">
                Ruang Cerita memakai akun siswa yang sudah terdaftar di sekolah. Belum punya akun? Daftar memakai
                NIS dan kode aktivasi kelas yang diberikan Guru BK.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('login') }}" class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Daftar akun siswa
                </a>
            </div>
        @elseif (auth()->user()->isStudent())
            <h2 class="text-lg font-bold text-slate-900">Lanjutkan ceritamu</h2>
            <p class="mt-2 text-sm text-slate-600">
                Kamu sudah masuk sebagai siswa. Buka keluhan untuk menulis cerita baru, atau lanjutkan percakapan
                yang sudah ada bersama Guru BK.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('student.complaints.create') }}" class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                    Tulis keluhan
                </a>
                <a href="{{ route('student.conversation.show') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Buka percakapan saya
                </a>
            </div>
        @elseif (auth()->user()->isCounselor())
            <h2 class="text-lg font-bold text-slate-900">Anda masuk sebagai Guru BK</h2>
            <p class="mt-2 text-sm text-slate-600">
                Ruang Cerita hanya untuk akun siswa. Percakapan siswa yang ditugaskan kepada Anda dikelola melalui
                menu percakapan Guru BK.
            </p>
            <a href="{{ route('counselor.conversations.index') }}" class="mt-4 inline-block rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                Buka daftar percakapan
            </a>
        @else
            <h2 class="text-lg font-bold text-slate-900">Anda masuk sebagai Pengelola Sistem</h2>
            <p class="mt-2 text-sm text-slate-600">
                Ruang Cerita tidak menyediakan alur menulis cerita untuk Pengelola Sistem. Gunakan dashboard untuk
                pengelolaan akun, kelas, dan roster.
            </p>
            <a href="{{ route('admin.dashboard') }}" class="mt-4 inline-block rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                Buka dashboard
            </a>
        @endguest

        <p class="mt-4 text-xs text-slate-500">
            Akses tetap diperiksa di backend: alur keluhan dan percakapan siswa hanya dapat dibuka oleh akun siswa
            yang berhak, meskipun URL diketik langsung.
        </p>
    </section>
@endsection
