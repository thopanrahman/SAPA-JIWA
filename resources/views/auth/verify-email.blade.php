@extends('layouts.guest')

@section('title', 'Verifikasi Email — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Verifikasi email</h2>

    @if ($email)
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            Kami mengirim tautan verifikasi ke <strong class="text-slate-900 dark:text-white">{{ $email }}</strong>.
            Buka tautan tersebut untuk mengaktifkan akun, lalu masuk.
        </p>
    @else
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            Masukkan email yang kamu daftarkan untuk menerima tautan verifikasi.
        </p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6 space-y-3">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Email</label>
            <input id="email" name="email" type="email" required value="{{ old('email', $email) }}"
                   autocomplete="email"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6] dark:bg-purple-600 dark:hover:bg-purple-500">
            Kirim tautan verifikasi
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600 dark:text-slate-300">
        Sudah terverifikasi?
        <a href="{{ route('login') }}" class="font-bold text-[#7138D3] hover:text-[#5B21B6] hover:underline dark:text-purple-300 dark:hover:text-purple-200">Masuk</a>
    </p>
@endsection
