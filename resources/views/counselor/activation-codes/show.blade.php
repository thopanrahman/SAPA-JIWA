@extends('layouts.app')

@section('title', 'Detail Kode Aktivasi — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.activation-codes.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar kode</a>

    @if ($plain)
        <div class="mt-4 rounded-xl border border-teal-300 bg-teal-50 p-6">
            <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Kode aktivasi (tampil sekali)</p>
            <p class="mt-2 font-mono text-2xl font-bold tracking-widest text-teal-900">{{ $plain }}</p>
            <p class="mt-2 text-sm text-teal-800">
                Salin dan sampaikan kepada siswa kelas <strong>{{ $code->schoolClass?->class_name }}</strong>.
                Kode tidak dapat ditampilkan lagi setelah halaman ini ditinggalkan.
            </p>
        </div>
    @endif

    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-bold text-slate-900">
            Kode untuk {{ $code->schoolClass?->class_name ?? '—' }}
            <span class="text-sm font-normal text-slate-500">({{ $code->schoolClass?->academic_year }})</span>
        </h1>

        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pemakaian</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $code->used_count }} dari {{ $code->max_uses }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Berlaku sampai</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $code->expires_at?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dibuat</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $code->created_at?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">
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
                        class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                    Cabut kode ini
                </button>
            </form>
        @endif
    </div>

    <h2 class="mt-8 text-lg font-semibold text-slate-900">Riwayat pemakaian</h2>
    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Siswa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($code->usages()->with('roster')->get() as $usage)
                    <tr>
                        <td class="px-4 py-3 text-slate-600">{{ $usage->registered_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-slate-900">{{ $usage->roster?->student_name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-4 py-6 text-center text-slate-500">Belum ada pemakaian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
