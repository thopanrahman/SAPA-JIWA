<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SAPA JIWA')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold tracking-tight text-slate-900">
                SAPA JIWA
                <span class="ml-2 rounded-full bg-teal-50 px-2 py-1 text-xs font-medium text-teal-700 ring-1 ring-teal-200">
                    {{ auth()->user()?->role === 'system_admin' ? 'Pengelola Sistem' : (auth()->user()?->role === 'counselor' ? 'Guru BK' : 'Siswa') }}
                </span>
            </a>

            <nav class="flex flex-wrap items-center gap-4 text-sm">
                @if (auth()->user()?->isSystemAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-700 hover:text-teal-700">Dashboard</a>
                    <a href="{{ route('admin.users.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Akun</a>
                    <a href="{{ route('admin.classes.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Kelas</a>
                    <a href="{{ route('admin.rosters.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Roster</a>
                @elseif (auth()->user()?->isCounselor())
                    <a href="{{ route('counselor.dashboard') }}" class="font-medium text-slate-700 hover:text-teal-700">Dashboard</a>
                    <a href="{{ route('counselor.complaints.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Keluhan</a>
                    <a href="{{ route('counselor.conversations.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Percakapan</a>
                    <a href="{{ route('counselor.students.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Siswa</a>
                    <a href="{{ route('counselor.announcements.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Pengumuman</a>
                    <a href="{{ route('counselor.motivations.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Motivasi</a>
                    <a href="{{ route('counselor.activation-codes.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Kode aktivasi</a>
                @else
                    <a href="{{ route('student.dashboard') }}" class="font-medium text-slate-700 hover:text-teal-700">Dashboard</a>
                    <a href="{{ route('student.complaints.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Keluhan saya</a>
                    <a href="{{ route('student.conversation.show') }}" class="font-medium text-slate-700 hover:text-teal-700">Percakapan</a>
                    <a href="{{ route('student.announcements.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Pengumuman</a>
                    <a href="{{ route('student.motivations.index') }}" class="font-medium text-slate-700 hover:text-teal-700">Motivasi</a>
                @endif

                @php($unreadNotifications = auth()->user()->notifications()->whereNull('read_at')->count())
                <a href="{{ route('notifications.index') }}" class="font-medium text-slate-700 hover:text-teal-700">
                    Notifikasi
                    @if ($unreadNotifications > 0)
                        <span class="ml-1 rounded-full bg-rose-100 px-1.5 py-0.5 text-[11px] font-semibold text-rose-700">{{ $unreadNotifications }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.show') }}" class="text-slate-500 hover:text-slate-800">Profil</a>
                <a href="{{ route('help') }}" class="text-slate-500 hover:text-slate-800">Bantuan</a>

                <a href="{{ route('password.change.edit') }}" class="text-slate-500 hover:text-slate-800">Ganti password</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 transition hover:bg-slate-100">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-10 pt-4 text-xs text-slate-400">
        SAPA JIWA — MTs Muhammadiyah 1 Samarinda. Bukan layanan darurat; dalam keadaan mendesak temui orang dewasa
        tepercaya atau petugas sekolah.
    </footer>
</body>
</html>
