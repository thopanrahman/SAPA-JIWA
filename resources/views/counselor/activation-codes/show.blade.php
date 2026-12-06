@extends('layouts.bk-dashboard')

@section('title', 'Detail Kode Aktivasi — SAPA JIWA')
@section('header_title', 'Detail Kode Aktivasi')
@section('header_subtitle', 'Informasi masa berlaku, kuota pemakaian, dan riwayat aktivasi siswa.')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('counselor.activation-codes.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                &larr; Kembali ke daftar kode
            </a>
        </div>

        @if ($plain)
            <div class="rounded-[1.75rem] border border-purple-300 bg-[#EDE5FA] p-6 shadow-xs dark:border-purple-700 dark:bg-purple-950/40">
                <p class="text-xs font-bold uppercase tracking-wider text-[#7C3AED] dark:text-purple-300">Kode aktivasi (tampil sekali)</p>
                <p class="mt-2 font-mono text-2xl font-extrabold tracking-widest text-slate-900 dark:text-white">{{ $plain }}</p>
                <p class="mt-2 text-xs leading-relaxed text-slate-700 sm:text-sm dark:text-slate-200">
                    Salin dan sampaikan kepada siswa kelas <strong>{{ $code->schoolClass?->class_name }}</strong>.
                    Kode tidak dapat ditampilkan lagi setelah halaman ini ditinggalkan.
                </p>
            </div>
        @endif

        <section class="rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <h2 class="text-lg font-extrabold text-slate-900 font-heading dark:text-white">
                Kode untuk {{ $code->schoolClass?->class_name ?? '—' }}
                <span class="text-sm font-normal text-slate-500 dark:text-slate-400">({{ $code->schoolClass?->academic_year }})</span>
            </h2>

            <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl bg-[#F7F4FC] p-4 dark:bg-[#11111B]">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pemakaian</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $code->used_count }} dari {{ $code->max_uses }}</dd>
                </div>
                <div class="rounded-2xl bg-[#F7F4FC] p-4 dark:bg-[#11111B]">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Berlaku sampai</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $code->expires_at?->format('d/m/Y H:i') }}</dd>
                </div>
                <div class="rounded-2xl bg-[#F7F4FC] p-4 dark:bg-[#11111B]">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dibuat</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $code->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
                <div class="rounded-2xl bg-[#F7F4FC] p-4 dark:bg-[#11111B]">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                        @if ($code->revoked_at)
                            Dicabut pada {{ $code->revoked_at->format('d/m/Y H:i') }}
                        @elseif ($code->expires_at->isPast())
                            Kedaluwarsa
                        @elseif ($code->used_count >= $code->max_uses)
                            Kuota habis
                        @else
                            Aktif
                        @endif
                    </dd>
                </div>
            </dl>

            @if (! $code->revoked_at && $code->expires_at->isFuture())
                <form method="POST" action="{{ route('counselor.activation-codes.revoke', $code) }}" class="mt-6">
                    @csrf
                    <button type="submit"
                            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                        Cabut kode ini
                    </button>
                </form>
            @endif
        </section>

        <section class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <h2 class="text-base font-extrabold text-slate-900 font-heading dark:text-white">Riwayat pemakaian</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-4 py-2.5">Waktu</th>
                            <th class="rounded-r-xl px-4 py-2.5">Siswa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($code->usages()->with('roster')->get() as $usage)
                            <tr>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $usage->registered_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $usage->roster?->student_name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada pemakaian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
