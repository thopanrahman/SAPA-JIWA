@extends('layouts.guest')

@section('title', 'Daftar — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900">Daftar akun</h2>
    <p class="mt-1 text-sm text-slate-500">
        Pilih peranmu, lalu verifikasi email sebelum masuk.
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Email aktif</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Peran</label>
            <select id="role" name="role" required
                    class="mt-1.5 block w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
                <option value="student" @selected(old('role', 'student') === 'student')>Siswa</option>
                <option value="teacher" @selected(old('role') === 'teacher')>Guru</option>
            </select>
            @error('role')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
            <p class="mt-1 text-xs text-slate-500">Minimal 15 karakter, maksimal 72 byte.</p>
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-purple-900">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7138D3]/20">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6]">
            Daftar
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-bold text-[#7138D3] hover:text-[#5B21B6] hover:underline">Masuk</a>
    </p>
@endsection
