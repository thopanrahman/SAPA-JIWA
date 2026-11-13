@extends('layouts.app')

@section('title', 'Dashboard Siswa — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Siswa</h1>
    <p class="mt-1 text-sm text-slate-500">Halo, {{ auth()->user()->name }}.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">
                {{ $roster?->schoolClass?->class_name ?? 'Belum terhubung roster' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">NIS: {{ $roster?->nis ?? '—' }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Keluhan terkirim</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $complaintCount }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Notifikasi belum dibaca</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $unreadNotifications }}</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('student.complaints.create') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Tulis keluhan
        </a>
        <a href="{{ route('student.complaints.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Lihat keluhan saya
        </a>
    </div>

    <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">
        Fitur chat dan pendampingan real-time belum tersedia pada tahap ini.
    </div>
@endsection
