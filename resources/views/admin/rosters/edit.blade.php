@extends('layouts.app')

@section('title', 'Edit Data Siswa: ' . $roster->student_name . ' — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.rosters.show', $roster) }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke detail siswa</a>

    <div class="mt-4 max-w-2xl">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Edit Data Siswa & Pindah Kelas</h1>
        <p class="mt-1 text-sm text-slate-500">
            Perbarui nama resmi, status siswa, atau lakukan perpindahan kelas secara individual.
        </p>

        <form method="POST" action="{{ route('admin.rosters.update', $roster) }}" class="mt-6 space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700">Nomor Induk Siswa (NIS)</label>
                <input type="text" value="{{ $roster->nis }}" disabled
                       class="mt-1 block w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-500">
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                    <strong class="text-slate-700">Pemberitahuan:</strong> NIS merupakan identitas resmi siswa di sekolah dan tidak dapat diubah melalui formulir ini. Koreksi NIS memerlukan prosedur administratif khusus.
                </p>
            </div>

            <div>
                <label for="student_name" class="block text-sm font-medium text-slate-700">Nama Resmi Siswa</label>
                <input id="student_name" name="student_name" type="text" value="{{ old('student_name', $roster->student_name) }}" required maxlength="150"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
                <p class="mt-1 text-xs text-slate-500">Nama lengkap sesuai buku induk / dokumen resmi sekolah.</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                <h2 class="text-sm font-semibold text-slate-900">Perpindahan Kelas Individual</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pilih kelas tujuan baru jika siswa berpindah kelas. Riwayat lama akan ditutup dan riwayat baru akan dicatat di database.
                </p>

                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kelas Asal (Saat Ini)</span>
                        <p class="mt-1 text-sm font-bold text-slate-800">
                            {{ $roster->schoolClass?->class_name ?? '—' }}
                        </p>
                        <p class="text-xs text-slate-500">Tahun Ajaran {{ $roster->schoolClass?->academic_year ?? '—' }}</p>
                    </div>

                    <div>
                        <label for="class_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-700">Kelas Tujuan</label>
                        <select id="class_id" name="class_id" required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
                            @foreach ($classes as $class)
                                <option value="{{ $class->class_id }}" @selected((int) old('class_id', $roster->class_id) === (int) $class->class_id)>
                                    {{ $class->class_name }} ({{ $class->academic_year }}) {{ ! $class->is_active ? '[Kelas Nonaktif]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Hanya kelas aktif yang dapat dipilih sebagai tujuan perpindahan.</p>
                    </div>
                </div>
            </div>

            <div>
                <label for="student_status" class="block text-sm font-medium text-slate-700">Status Siswa</label>
                <select id="student_status" name="student_status" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
                    <option value="active" @selected(old('student_status', $roster->student_status) === 'active')>Aktif</option>
                    <option value="inactive" @selected(old('student_status', $roster->student_status) === 'inactive')>Nonaktif</option>
                    <option value="graduated" @selected(old('student_status', $roster->student_status) === 'graduated')>Lulus</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">
                    Mengubah status menjadi "Lulus" atau "Nonaktif" akan otomatis menonaktifkan akun login SAPA JIWA jika siswa sudah terdaftar.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
                <button type="submit"
                        class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.rosters.show', $roster) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
