@extends('layouts.bk-dashboard')

@section('title', 'Buat Kode Aktivasi — SAPA JIWA')
@section('header_title', 'Buat Kode Aktivasi')
@section('header_subtitle', 'Kuota mengikuti jumlah siswa aktif di kelas yang belum memiliki akun. Kode berlaku tujuh hari.')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('counselor.activation-codes.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                &larr; Kembali ke daftar kode
            </a>
        </div>

        <section class="max-w-xl rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Pilih Kelas</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Membuat kode baru otomatis mencabut kode aktif sebelumnya di kelas yang sama.
            </p>

            <form method="POST" action="{{ route('counselor.activation-codes.store') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="class_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Kelas</label>
                    <select id="class_id" name="class_id" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/60">
                        @foreach ($classes as $class)
                            <option value="{{ $class->class_id }}" @selected(old('class_id') == $class->class_id)
                                    @disabled($class->pending_students === 0)>
                                {{ $class->class_name }} ({{ $class->academic_year }}) —
                                {{ $class->pending_students }} siswa belum berakun
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Kelas tanpa siswa belum berakun tidak dapat dipilih.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                        Buat kode
                    </button>
                    <a href="{{ route('counselor.activation-codes.index') }}"
                       class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </a>
                </div>
            </form>
        </section>
    </div>
@endsection
