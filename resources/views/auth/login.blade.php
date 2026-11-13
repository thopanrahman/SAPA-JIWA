@extends('layouts.guest')

@section('title', 'Masuk — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Masuk</h2>
    <p class="mt-1 text-sm text-slate-500">Gunakan akun SAPA JIWA Anda.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-300">
            Masuk
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('password.request') }}" class="font-medium text-teal-700 hover:underline">Lupa password?</a>
    </p>

    <p class="mt-2 text-center text-sm text-slate-500">
        Siswa baru?
        <a href="{{ route('register') }}" class="font-medium text-teal-700 hover:underline">Daftar dengan kode aktivasi</a>
    </p>
@endsection
