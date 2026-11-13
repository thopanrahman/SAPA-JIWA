@extends('layouts.app')

@section('title', 'Dashboard Pengelola — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Pengelola Sistem</h1>
    <p class="mt-1 text-sm text-slate-500">Halo, {{ auth()->user()->name }}.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akun Pengelola</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $usersByRole['system_admin'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akun Guru BK</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $usersByRole['counselor'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akun Siswa</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $usersByRole['student'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Roster &amp; keluhan</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $totalRosters }} / {{ $totalComplaints }}</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('admin.users.index') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Kelola akun
        </a>
        <a href="{{ route('admin.users.create') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Buat akun Guru BK
        </a>
    </div>

    <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">
        Akses Pengelola ke data sensitif wajib tercatat di audit. Fitur laporan dan penghapusan permanen belum tersedia.
    </div>
@endsection
