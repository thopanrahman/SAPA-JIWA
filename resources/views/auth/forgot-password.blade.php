@extends('layouts.guest')

@section('title', 'Lupa Password — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Lupa password</h2>
    <p class="mt-1 text-sm text-slate-500">
        Masukkan email akun Anda. Jika terdaftar, kami mengirim tautan reset.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Kirim tautan reset
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('login') }}" class="font-medium text-teal-700 hover:underline">Kembali ke halaman masuk</a>
    </p>
@endsection
