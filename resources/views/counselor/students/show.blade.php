@extends('layouts.app')

@section('title', 'Detail Siswa — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.students.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar siswa</a>

    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center gap-4">
            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full border-4 border-[#EDE5FA] bg-[#EDE5FA] shadow-sm">
                <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                     alt="Foto profil {{ $roster->student_name }}"
                     class="h-full w-full object-cover object-top">
            </div>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $roster->student_name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    NIS <span class="font-mono">{{ $roster->nis }}</span>
                    &middot; Kelas {{ $roster->schoolClass?->class_name ?? '—' }}
                    &middot; Status {{ $roster->student_status }}
                </p>
                <p class="mt-2 text-sm text-slate-500">
                    Akun SAPA JIWA: {{ $roster->user_id ? 'sudah terhubung' : 'belum terhubung' }}
                </p>
            </div>
        </div>
    </div>

    <h2 class="mt-8 text-lg font-semibold text-slate-900">Riwayat kelas</h2>
    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Tahun Ajaran</th>
                    <th class="px-4 py-3">Mulai</th>
                    <th class="px-4 py-3">Selesai</th>
                    <th class="px-4 py-3">Sumber</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($roster->classHistories as $history)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $history->schoolClass?->class_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $history->schoolClass?->academic_year ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $history->started_at?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $history->ended_at?->format('d/m/Y') ?? 'Sekarang' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $history->source ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-6 text-sm text-slate-500">
        Keluhan dan pesan chat belum ditampilkan pada tahap ini.
    </p>

    @if ($roster->user_id)
        <section class="mt-10 rounded-xl border border-rose-200 bg-rose-50 p-6">
            <h2 class="text-lg font-bold text-rose-900">Hapus permanen data siswa</h2>
            <p class="mt-2 text-sm text-rose-900">
                Tindakan ini menghapus akun SAPA JIWA, keluhan, percakapan, pesan, lampiran, notifikasi, dan data turunan.
                Roster sekolah tetap dipertahankan dan penghapusan dicatat pada deletion ledger serta audit log.
                Lakukan hanya setelah keputusan dan konfirmasi Guru BK.
            </p>

            <form method="POST" action="{{ route('counselor.students.destroy', $roster) }}"
                  class="mt-4 max-w-md space-y-3"
                  onsubmit="return confirm('Hapus permanen seluruh data SAPA JIWA siswa ini?');">
                @csrf

                <div>
                    <label for="nis" class="block text-sm font-medium text-rose-900">
                        Ketik NIS siswa untuk konfirmasi ({{ $roster->nis }})
                    </label>
                    <input id="nis" name="nis" type="text" required autocomplete="off"
                           class="mt-1 block w-full rounded-lg border border-rose-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="reason" class="block text-sm font-medium text-rose-900">Alasan (opsional)</label>
                    <input id="reason" name="reason" type="text" maxlength="500"
                           class="mt-1 block w-full rounded-lg border border-rose-300 px-3 py-2 text-sm">
                </div>

                <label class="flex items-start gap-2 text-sm text-rose-900">
                    <input type="checkbox" name="confirm" value="1" required class="mt-0.5 h-4 w-4 rounded border-rose-300">
                    Saya sudah mengonfirmasi penghapusan ini sesuai prosedur sekolah.
                </label>

                <button type="submit"
                        class="rounded-lg bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-800">
                    Hapus permanen
                </button>
            </form>
        </section>
    @endif
@endsection
