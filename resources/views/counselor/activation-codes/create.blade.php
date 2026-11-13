@extends('layouts.app')

@section('title', 'Buat Kode Aktivasi — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.activation-codes.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar kode</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Buat kode aktivasi</h1>
    <p class="mt-1 text-sm text-slate-500">
        Kuota kode mengikuti jumlah siswa aktif di kelas yang belum memiliki akun. Kode berlaku tujuh hari dan
        mencabut kode aktif sebelumnya di kelas yang sama.
    </p>

    <form method="POST" action="{{ route('counselor.activation-codes.store') }}" class="mt-6 max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf

        <div>
            <label for="class_id" class="block text-sm font-medium text-slate-700">Kelas</label>
            <select id="class_id" name="class_id" required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
                @foreach ($classes as $class)
                    <option value="{{ $class->class_id }}" @selected(old('class_id') == $class->class_id)
                            @disabled($class->pending_students === 0)>
                        {{ $class->class_name }} ({{ $class->academic_year }}) —
                        {{ $class->pending_students }} siswa belum berakun
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Kelas tanpa siswa belum berakun tidak dapat dipilih.</p>
        </div>

        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Buat kode
        </button>
    </form>
@endsection
