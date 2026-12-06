@extends('layouts.bk-dashboard')

@section('title', 'Detail Siswa — SAPA JIWA')
@section('header_title', 'Detail Siswa')
@section('header_subtitle', 'Data roster resmi, riwayat kelas, dan pengelolaan penghapusan data siswa.')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('counselor.students.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                &larr; Kembali ke daftar siswa
            </a>
        </div>

        <section class="rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-center gap-4">
                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full border-4 border-[#EDE5FA] bg-[#EDE5FA] shadow-sm dark:border-purple-900/60 dark:bg-purple-950/60">
                    <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                         alt="Foto profil {{ $roster->student_name }}"
                         class="h-full w-full object-cover object-top">
                </div>
                <div class="min-w-0">
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">{{ $roster->student_name }}</h2>
                    <p class="mt-1 text-xs text-slate-600 sm:text-sm dark:text-slate-300">
                        NIS <span class="font-mono font-semibold">{{ $roster->nis }}</span>
                        &middot; Kelas {{ $roster->schoolClass?->class_name ?? '—' }}
                        &middot; Status {{ $roster->student_status }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        Akun SAPA JIWA:
                        <span class="font-semibold {{ $roster->user_id ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $roster->user_id ? 'sudah terhubung' : 'belum terhubung' }}
                        </span>
                    </p>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <h2 class="text-base font-extrabold text-slate-900 font-heading dark:text-white">Riwayat kelas</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[540px] text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-4 py-2.5">Kelas</th>
                            <th class="px-4 py-2.5">Tahun Ajaran</th>
                            <th class="px-4 py-2.5">Mulai</th>
                            <th class="px-4 py-2.5">Selesai</th>
                            <th class="rounded-r-xl px-4 py-2.5">Sumber</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($roster->classHistories as $history)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $history->schoolClass?->class_name ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $history->schoolClass?->academic_year ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $history->started_at?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $history->ended_at?->format('d/m/Y') ?? 'Sekarang' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $history->source ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Belum ada riwayat kelas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($roster->user_id)
            <section class="rounded-[1.75rem] border border-rose-200 bg-rose-50/90 p-6 dark:border-rose-900/50 dark:bg-rose-950/20">
                <h2 class="text-base font-extrabold text-rose-900 font-heading dark:text-rose-200">Hapus permanen data siswa</h2>
                <p class="mt-2 text-xs leading-relaxed text-rose-900 sm:text-sm dark:text-rose-200/90">
                    Tindakan ini menghapus akun SAPA JIWA, keluhan, percakapan, pesan, lampiran, notifikasi, dan data turunan.
                    Roster sekolah tetap dipertahankan dan penghapusan dicatat pada deletion ledger serta audit log.
                    Lakukan hanya setelah keputusan dan konfirmasi Guru BK.
                </p>

                <form method="POST" action="{{ route('counselor.students.destroy', $roster) }}"
                      class="mt-4 max-w-md space-y-3"
                      data-confirm="Hapus permanen seluruh data SAPA JIWA siswa ini?">
                    @csrf

                    <div>
                        <label for="nis" class="block text-xs font-bold text-rose-900 dark:text-rose-200">
                            Ketik NIS siswa untuk konfirmasi ({{ $roster->nis }})
                        </label>
                        <input id="nis" name="nis" type="text" required autocomplete="off"
                               class="mt-1 block w-full rounded-xl border border-rose-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-rose-800 dark:bg-[#11111B] dark:text-white">
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-bold text-rose-900 dark:text-rose-200">Alasan (opsional)</label>
                        <input id="reason" name="reason" type="text" maxlength="500"
                               class="mt-1 block w-full rounded-xl border border-rose-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-rose-800 dark:bg-[#11111B] dark:text-white">
                    </div>

                    <label class="flex items-start gap-2 text-xs font-medium text-rose-900 sm:text-sm dark:text-rose-200">
                        <input type="checkbox" name="confirm" value="1" required class="mt-0.5 h-4 w-4 rounded border-rose-300 text-rose-600">
                        <span>Saya sudah mengonfirmasi penghapusan ini sesuai prosedur sekolah.</span>
                    </label>

                    <button type="submit"
                            class="rounded-xl bg-rose-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-rose-800">
                        Hapus permanen
                    </button>
                </form>
            </section>
        @endif
    </div>
@endsection
