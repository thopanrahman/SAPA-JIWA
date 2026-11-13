@extends('layouts.app')

@section('title', 'Impor Roster — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.rosters.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke roster</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Impor roster</h1>
    <p class="mt-1 text-sm text-slate-500">
        Unggah CSV/XLSX, periksa pratinjau per baris, lalu konfirmasi. Impor tidak menghapus akun atau riwayat.
    </p>

    <form method="POST" action="{{ route('admin.rosters.import.preview') }}" enctype="multipart/form-data"
          class="mt-6 max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf

        <div>
            <label for="file" class="block text-sm font-medium text-slate-700">Berkas roster</label>
            <input id="file" name="file" type="file" accept=".csv,.txt,.xlsx,.xls" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium">
            <p class="mt-1 text-xs text-slate-500">Maksimal 5 MB. Format: CSV, XLS, atau XLSX.</p>
        </div>

        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Pratinjau impor
        </button>
    </form>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-sm font-semibold text-slate-900">Format kolom</h2>
        <p class="mt-2 text-sm text-slate-600">Baris pertama harus header. Kolom wajib:</p>
        <table class="mt-3 min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="py-2 pr-6">Kolom</th>
                    <th class="py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-600">
                <tr><td class="py-2 pr-6 font-mono text-xs">nis</td><td class="py-2">Nomor induk siswa, unik.</td></tr>
                <tr><td class="py-2 pr-6 font-mono text-xs">student_name</td><td class="py-2">Nama lengkap siswa.</td></tr>
                <tr><td class="py-2 pr-6 font-mono text-xs">class_name</td><td class="py-2">Nama kelas, harus sudah dibuat.</td></tr>
                <tr><td class="py-2 pr-6 font-mono text-xs">academic_year</td><td class="py-2">Tahun ajaran kelas, mis. 2026/2027.</td></tr>
                <tr><td class="py-2 pr-6 font-mono text-xs">student_status</td><td class="py-2">Opsional: active, inactive, graduated.</td></tr>
            </tbody>
        </table>
    </div>
@endsection
