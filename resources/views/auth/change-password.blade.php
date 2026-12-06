@extends('layouts.guest')

@section('title', 'Ganti Password — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900">Ganti password</h2>
    <p class="mt-1 text-sm text-slate-500">
        Minimal 15 karakter. Setelah berhasil, sesi lain Anda akan berakhir.
    </p>

    <form method="POST" action="{{ route('password.change.update') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Password saat ini</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Password baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6]">
            Simpan password baru
        </button>
    </form>

    <p class="mt-5 text-center text-sm">
        <a href="{{ route('dashboard') }}" class="font-bold text-[#7138D3] hover:text-[#5B21B6] hover:underline">Kembali ke dashboard</a>
    </p>
@endsection
