@extends('layouts.app')

@section('title', 'Tambah Siswa — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.rosters.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke roster</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Tambah siswa</h1>

    <form method="POST" action="{{ route('admin.rosters.store') }}" class="mt-6 max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf

        <div>
            <label for="nis" class="block text-sm font-medium text-slate-700">NIS</label>
            <input id="nis" name="nis" type="text" value="{{ old('nis') }}" required maxlength="30"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="student_name" class="block text-sm font-medium text-slate-700">Nama lengkap</label>
            <input id="student_name" name="student_name" type="text" value="{{ old('student_name') }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="class_id" class="block text-sm font-medium text-slate-700">Kelas</label>
            <select id="class_id" name="class_id" required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
                @foreach ($classes as $class)
                    <option value="{{ $class->class_id }}" @selected(old('class_id') == $class->class_id)>
                        {{ $class->class_name }} ({{ $class->academic_year }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="student_status" class="block text-sm font-medium text-slate-700">Status siswa</label>
            <select id="student_status" name="student_status" required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
                <option value="active" @selected(old('student_status') === 'active')>Aktif</option>
                <option value="inactive" @selected(old('student_status') === 'inactive')>Nonaktif</option>
                <option value="graduated" @selected(old('student_status') === 'graduated')>Lulus</option>
            </select>
        </div>

        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Simpan siswa
        </button>
    </form>
@endsection
