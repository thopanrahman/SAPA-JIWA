@extends('layouts.app')

@section('title', 'Dashboard Guru BK — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Guru BK</h1>
    <p class="mt-1 text-sm text-slate-500">Halo, {{ auth()->user()->name }}.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Siswa aktif</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalStudents }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total keluhan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalComplaints }}</p>
            <p class="mt-1 text-xs text-rose-600">{{ $urgentComplaints }} ditandai prioritas</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pesan belum dibaca</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $unreadMessages }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $activeAssignments }} penugasan aktif</p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Statistik kategori keluhan</h2>
            <div class="mt-4 space-y-3">
                @php($totalCategory = max(1, $categoryCounts->sum()))
                @foreach ($categoryCounts as $key => $count)
                    @php($meta = config("sapa.complaint_categories.{$key}"))
                    <div>
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span class="font-medium">{{ $meta['label'] }}</span>
                            <span>{{ $count }}</span>
                        </div>
                        <div class="mt-1 h-2 w-full rounded-full bg-slate-100">
                            <div class="h-2 rounded-full" style="width: {{ round($count / $totalCategory * 100) }}%; background-color: {{ $meta['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Statistik perasaan</h2>
            <div class="mt-4 space-y-2">
                @php($totalFeeling = max(1, $feelingCounts->sum()))
                @foreach ($feelingCounts as $key => $count)
                    @php($meta = config("sapa.feelings.{$key}"))
                    <div class="flex items-center gap-3 text-xs text-slate-600">
                        <span class="w-24">{{ $meta['emoji'] }} {{ $meta['label'] }}</span>
                        <div class="h-2 flex-1 rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-teal-500" style="width: {{ round($count / $totalFeeling * 100) }}%;"></div>
                        </div>
                        <span class="w-8 text-right">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('counselor.complaints.index') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Lihat keluhan siswa
        </a>
        <a href="{{ route('counselor.conversations.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Percakapan
        </a>
        <a href="{{ route('counselor.reports.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Laporan
        </a>
        <a href="{{ route('counselor.students.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Daftar siswa
        </a>
    </div>
@endsection
