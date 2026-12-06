<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SAPA JIWA — Fondasi Aplikasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-6 py-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-10">
            <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">MTs Muhammadiyah 1 Samarinda</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">SAPA JIWA</h1>
            <p class="mt-3 text-base leading-relaxed text-slate-600">
                Website pendampingan dan komunikasi konseling siswa dengan Guru Bimbingan dan Konseling.
                Halaman ini hanya membuktikan bahwa fondasi teknis sudah berjalan.
            </p>

            <div class="mt-8 flex flex-wrap gap-2" aria-label="Peran pengguna">
                <span class="rounded-full bg-teal-50 px-3 py-1 text-sm font-medium text-teal-700 ring-1 ring-teal-200">Siswa</span>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-medium text-sky-700 ring-1 ring-sky-200">Guru BK</span>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-700 ring-1 ring-amber-200">Pengelola Sistem</span>
            </div>

            <section class="mt-8" x-data="togglePanel" data-open-label="Sembunyikan status" data-closed-label="Lihat status fondasi">
                <button type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                        x-on:click="toggle"
                        :aria-expanded="expanded"
                        aria-controls="status-fondasi">
                    <span x-text="toggleLabel">Lihat status fondasi</span>
                    <svg class="h-4 w-4 transition-transform" :class="arrowClass" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <dl id="status-fondasi" class="mt-4 grid gap-3 sm:grid-cols-2" x-show="open" x-cloak x-transition>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Backend</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Database</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800">{{ config('database.default') }} · {{ config('database.connections.' . config('database.default') . '.database') }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tampilan</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800">Blade · Tailwind CSS · Alpine.js</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Build</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800">Vite</dd>
                    </div>
                </dl>
            </section>

            <p class="mt-8 border-t border-slate-100 pt-6 text-sm text-slate-500">
                Tahap 2 selesai pada tingkat fondasi. Fitur bisnis (autentikasi, keluhan, chat) belum dibangun.
            </p>
        </div>
    </main>
</body>
</html>
