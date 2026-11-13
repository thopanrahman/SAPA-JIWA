@extends('layouts.guest')

@section('title', 'Daftar — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Daftar akun siswa</h2>
    <p class="mt-1 text-sm text-slate-500">
        Gunakan NIS yang terdaftar di sekolah dan kode aktivasi dari Guru BK.
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="nis" class="block text-sm font-medium text-slate-700">NIS</label>
            <input id="nis" name="nis" type="text" value="{{ old('nis') }}" required maxlength="30"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email aktif</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="activation_code" class="block text-sm font-medium text-slate-700">Kode aktivasi</label>
            <input id="activation_code" name="activation_code" type="text" value="{{ old('activation_code') }}" required
                   placeholder="Contoh: ABCD-EFGH-JKLM" autocomplete="off"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
            <p class="mt-1 text-xs text-slate-500">Minimal 15 karakter.</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Daftar
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-teal-700 hover:underline">Masuk</a>
    </p>
@endsection
