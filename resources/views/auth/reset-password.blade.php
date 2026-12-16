@extends('layouts.guest')

@section('title', 'Reset Password — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Atur password baru</h2>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Minimal 15 karakter. Gunakan frasa yang mudah Anda ingat.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                   autocomplete="username"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Password baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6] dark:bg-purple-600 dark:hover:bg-purple-500">
            Simpan password baru
        </button>
    </form>
@endsection
