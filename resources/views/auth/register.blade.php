@extends('layouts.guest')

@section('title', 'Daftar — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Daftar akun</h2>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Pilih peranmu, lalu verifikasi email sebelum masuk.
    </p>

    <div class="mt-4 rounded-xl border border-purple-200/80 bg-purple-50/75 px-4 py-3 text-xs leading-relaxed text-slate-700 dark:border-purple-900/60 dark:bg-purple-950/40 dark:text-slate-200">
        <p class="font-bold text-purple-900 dark:text-purple-200">Informasi akun &amp; privasi</p>
        <ul class="mt-1.5 list-disc space-y-1 pl-4">
            <li>SAPA JIWA <strong>bukan layanan anonim</strong>; pendaftaran memerlukan nama lengkap, email aktif, dan verifikasi email sebelum kamu bisa masuk.</li>
            <li>Cerita dan percakapan bersifat pribadi di akunmu sendiri, tidak ditampilkan ke publik, dan tidak otomatis dibaca pengguna lain maupun Guru BK.</li>
        </ul>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
            @error('name')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Email aktif</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
            @error('email')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Peran</label>
            <div class="relative mt-1.5">
                <select id="role" name="role" required
                        class="sapa-select min-h-[44px] w-full appearance-none rounded-xl border border-purple-200 bg-white bg-none py-2.5 pl-3.5 pr-10 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
                    <option value="student" @selected(old('role', 'student') === 'student')>Siswa</option>
                    <option value="teacher" @selected(old('role') === 'teacher')>Guru</option>
                </select>
                <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-purple-700 dark:text-purple-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 20 20" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
                    </svg>
                </span>
            </div>
            @error('role')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Minimal 15 karakter, maksimal 72 byte.</p>
            @error('password')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-200">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20 dark:border-purple-900/60 dark:bg-[#141022] dark:text-slate-100 dark:focus:border-purple-400">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6] dark:bg-purple-600 dark:hover:bg-purple-500">
            Daftar
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-600 dark:text-slate-300">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center px-1.5 font-bold text-[#7138D3] hover:text-[#5B21B6] hover:underline dark:text-purple-300 dark:hover:text-purple-200">Masuk</a>
    </p>
@endsection
