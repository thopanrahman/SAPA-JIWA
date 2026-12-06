@extends('layouts.bk-dashboard')

@section('title', 'Ubah Pengumuman — SAPA JIWA')
@section('header_title', 'Ubah Pengumuman')
@section('header_subtitle', 'Perbarui isi pengumuman atau atur status penerbitannya.')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('counselor.announcements.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                &larr; Kembali ke pengumuman
            </a>
        </div>

        @include('counselor.announcements._form')
    </div>
@endsection
