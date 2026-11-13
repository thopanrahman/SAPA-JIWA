@extends('layouts.app')

@section('title', 'Ubah Kelas — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.classes.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar kelas</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Ubah kelas</h1>

    <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="mt-6 max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="class_name" class="block text-sm font-medium text-slate-700">Nama kelas</label>
            <input id="class_name" name="class_name" type="text" value="{{ old('class_name', $class->class_name) }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <div>
            <label for="academic_year" class="block text-sm font-medium text-slate-700">Tahun ajaran</label>
            <input id="academic_year" name="academic_year" type="text" value="{{ old('academic_year', $class->academic_year) }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $class->is_active))
                   class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-300">
            Kelas aktif
        </label>

        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Simpan perubahan
        </button>
    </form>
@endsection
