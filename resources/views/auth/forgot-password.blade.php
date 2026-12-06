@extends('layouts.guest')

@section('title', 'Lupa Password — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900">Lupa password</h2>
    <p class="mt-1 text-sm text-slate-500">
        Masukkan email akun Anda. Jika terdaftar, kami mengirim tautan reset.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6]">
            Kirim tautan reset
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('login') }}" class="font-bold text-[#7138D3] hover:text-[#5B21B6] hover:underline">Kembali ke halaman masuk</a>
    </p>
@endsection
