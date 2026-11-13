@extends('layouts.guest')

@section('title', 'Ganti Password — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Ganti password</h2>
    <p class="mt-1 text-sm text-slate-500">
        Minimal 15 karakter. Setelah berhasil, sesi lain Anda akan berakhir.
    </p>

    <form method="POST" action="{{ route('password.change.update') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="current_password" class="block text-sm font-medium text-slate-700">Password saat ini</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Simpan password baru
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('dashboard') }}" class="font-medium text-teal-700 hover:underline">Kembali ke dashboard</a>
    </p>
@endsection
