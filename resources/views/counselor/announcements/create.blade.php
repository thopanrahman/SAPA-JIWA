@extends('layouts.app')

@section('title', 'Buat Pengumuman — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.announcements.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke pengumuman</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Buat pengumuman</h1>

    <div class="mt-5">
        @include('counselor.announcements._form')
    </div>
@endsection
