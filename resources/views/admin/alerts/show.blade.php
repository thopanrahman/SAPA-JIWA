@extends('layouts.app')

@section('title', $alert->reference_code.' | Detail Kendala SAPA JIWA')
@section('topbar_title', 'Detail Kendala Sistem')

@php
    use App\Models\SystemAlert;
    use App\Services\AuditPresenter;

    $severityBadge = match ($alert->severity) {
        SystemAlert::SEVERITY_CRITICAL => 'bg-rose-100 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:ring-rose-800/60',
        SystemAlert::SEVERITY_HIGH => 'bg-orange-100 text-orange-800 ring-1 ring-orange-200 dark:bg-orange-950/70 dark:text-orange-200 dark:ring-orange-800/60',
        SystemAlert::SEVERITY_MEDIUM => 'bg-amber-100 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:ring-amber-800/60',
        default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700',
    };

    $statusBadge = match ($alert->status) {
        SystemAlert::STATUS_NEW => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300',
        SystemAlert::STATUS_INVESTIGATING => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300',
        SystemAlert::STATUS_IN_PROGRESS => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300',
        SystemAlert::STATUS_RESOLVED => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
        default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300',
    };
@endphp

@section('content')
<div class="space-y-6">
    {{-- Navigasi Kembali & Header --}}
    <div class="space-y-3">
        <a href="{{ route('admin.alerts.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#7138D3] dark:text-slate-400 dark:hover:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Kembali ke Pusat Notifikasi Kendala</span>
        </a>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono rounded-md bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-800 dark:bg-[#27273A] dark:text-slate-100">
                        {{ $alert->reference_code }}
                    </span>
                    <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold {{ $severityBadge }}">
                        {{ $alert->severityLabel() }}
                    </span>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">
                        {{ $alert->statusLabel() }}
                    </span>
                    <span class="rounded-md px-2 py-1 text-[11px] font-semibold {{ $alert->source === SystemAlert::SOURCE_AUTOMATIC ? 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200' : 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200' }}">
                        {{ $alert->sourceLabel() }}
                    </span>
                    @if ($alert->occurrence_count > 1)
                        <span class="rounded-md bg-slate-900 px-2 py-1 font-mono text-[11px] font-bold text-white dark:bg-slate-100 dark:text-slate-900">
                            Terjadi {{ $alert->occurrence_count }}x
                        </span>
                    @endif
                </div>
                <h1 class="font-heading mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                    {{ $alert->title }}
                </h1>
            </div>

            {{-- Aksi Cepat Status --}}
            <div class="flex flex-wrap items-center gap-2">
                @if (! $alert->isRead())
                    <form method="POST" action="{{ route('admin.alerts.read', $alert) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-[38px] items-center rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200">
                            Tandai Sudah Dibaca
                        </button>
                    </form>
                @endif

                @if ($alert->status === SystemAlert::STATUS_NEW)
                    <form method="POST" action="{{ route('admin.alerts.status', $alert) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ SystemAlert::STATUS_INVESTIGATING }}">
                        <button type="submit"
                                class="inline-flex min-h-[38px] items-center rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-sky-700">
                            Mulai Pemeriksaan
                        </button>
                    </form>
                @endif

                @if (in_array($alert->status, [SystemAlert::STATUS_NEW, SystemAlert::STATUS_INVESTIGATING], true))
                    <form method="POST" action="{{ route('admin.alerts.status', $alert) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ SystemAlert::STATUS_IN_PROGRESS }}">
                        <button type="submit"
                                class="inline-flex min-h-[38px] items-center rounded-xl bg-amber-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                            Sedang Ditangani
                        </button>
                    </form>
                @endif

                @if ($alert->status !== SystemAlert::STATUS_RESOLVED)
                    <form method="POST" action="{{ route('admin.alerts.status', $alert) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ SystemAlert::STATUS_RESOLVED }}">
                        <button type="submit"
                                class="inline-flex min-h-[38px] items-center rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                            Tandai Selesai
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri (8): Deskripsi Aman, Metadata Teknis, Timeline, Audit Log --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Deskripsi Aman --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Deskripsi Kejadian</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $alert->description }}</p>

                @if ($alert->resolution_notes)
                    <div class="mt-4 rounded-lg border border-emerald-200/80 bg-emerald-50/70 p-3.5 text-xs text-emerald-950 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-200">
                        <p class="font-semibold">Catatan Penanganan Terakhir</p>
                        <p class="mt-1 whitespace-pre-line">{{ $alert->resolution_notes }}</p>
                    </div>
                @endif

                <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-[#27273A] dark:text-slate-400">
                    Deskripsi dan konteks telah disanitasi di server: tidak memuat isi percakapan konseling, keluhan pribadi siswa, kata sandi, token sesi, maupun kredensial sistem.
                </p>
            </section>

            {{-- Metadata Teknis & Konteks --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Metadata Teknis &amp; Konteks</h2>

                <dl class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kategori Kendala</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $alert->categoryLabel() }}</dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Fitur / Modul Terdampak</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $alert->feature_name }}</dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Role &amp; Pengguna Terkait</dt>
                        <dd class="mt-1 font-semibold text-slate-900 dark:text-white">
                            {{ $alert->roleLabel() }}
                            @if ($alert->reporter)
                                |
                                <a href="{{ route('admin.users.show', $alert->reporter) }}"
                                   class="text-[#7138D3] hover:underline dark:text-purple-300">
                                    {{ $alert->reporter->name }}
                                </a>
                            @endif
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Rute / Metode</dt>
                        <dd class="mt-1 font-mono text-slate-800 dark:text-slate-200">
                            {{ $alert->http_method ? $alert->http_method.' ' : '' }}{{ $alert->route_name ?? '-' }}
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Referensi Log Teknis</dt>
                        <dd class="mt-1 font-mono text-slate-800 dark:text-slate-200">{{ $alert->log_reference ?? 'Tidak tersedia' }}</dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kelas Exception</dt>
                        <dd class="mt-1 font-mono text-slate-800 dark:text-slate-200">{{ $alert->exception_class ?? '-' }}</dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pertama / Terakhir Terjadi</dt>
                        <dd class="mt-1 font-mono text-slate-800 dark:text-slate-200">
                            {{ $alert->first_occurred_at?->format('d/m/Y H:i:s') ?? '-' }}
                            @if ($alert->occurrence_count > 1)
                                <span class="block text-[11px] text-slate-500">Terakhir: {{ $alert->last_occurred_at?->format('d/m/Y H:i:s') }}</span>
                            @endif
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Penanggung Jawab &amp; Waktu Baca</dt>
                        <dd class="mt-1 text-slate-800 dark:text-slate-200">
                            <span class="font-semibold">{{ $alert->handler?->name ?? 'Belum ditugaskan' }}</span>
                            <span class="block text-[11px] text-slate-500">
                                Dibaca: {{ $alert->read_at ? $alert->read_at->format('d/m/Y H:i') : 'Belum dibaca' }}
                                @if ($alert->resolved_at)
                                    | Ditutup: {{ $alert->resolved_at->format('d/m/Y H:i') }}
                                @endif
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Timeline Riwayat Penanganan --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Penanganan</h2>

                <ol class="mt-4 space-y-3">
                    @forelse ($alert->histories as $history)
                        <li class="rounded-lg border border-slate-100 bg-slate-50/70 p-3.5 text-xs dark:border-[#27273A] dark:bg-[#14121F]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">
                                    {{ $history->actionLabel() }}
                                    @if ($history->from_status && $history->to_status && $history->from_status !== $history->to_status)
                                        : {{ SystemAlert::statuses()[$history->from_status] ?? $history->from_status }}
                                        &rarr;
                                        {{ SystemAlert::statuses()[$history->to_status] ?? $history->to_status }}
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $history->created_at?->format('d/m/Y H:i:s') ?? '-' }}
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Pelaku: <strong class="text-slate-700 dark:text-slate-200">{{ $history->actor?->name ?? 'Sistem Otomatis' }}</strong>
                            </p>
                            @if ($history->note)
                                <p class="mt-1.5 whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $history->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs text-slate-500 dark:text-slate-400">Belum ada riwayat penanganan.</li>
                    @endforelse
                </ol>
            </section>

            {{-- Jejak Audit Log Terkait --}}
            <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
                    <div>
                        <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Jejak Audit Log Terkait</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Catatan permanen pada tabel <code class="font-mono">audit_logs</code> untuk insiden ini.</p>
                    </div>
                    <a href="{{ route('admin.audit.index', ['category' => 'alerts']) }}"
                       class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                        Buka Audit Log
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/70 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-2.5">Waktu</th>
                                <th class="px-4 py-2.5">Pelaku</th>
                                <th class="px-4 py-2.5">Tindakan</th>
                                <th class="px-5 py-2.5 text-right">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                            @forelse ($relatedAuditLogs as $log)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-2.5 font-mono text-[11px] text-slate-500">{{ $log->occurred_at?->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-200">{{ $log->actor?->name ?? 'Sistem Otomatis' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</span>
                                        <span class="block font-mono text-[10px] text-slate-500">{{ $log->action }}</span>
                                    </td>
                                    <td class="px-5 py-2.5 text-right font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                        @if (isset($log->metadata['old_status'], $log->metadata['new_status']))
                                            {{ $log->metadata['old_status'] }} &rarr; {{ $log->metadata['new_status'] }}
                                        @else
                                            {{ $log->result }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-6 text-center text-slate-500 dark:text-slate-400">Belum ada entri audit log terkait.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Kolom Kanan (4): Panel Penanganan Status & Catatan --}}
        <div class="space-y-6 lg:col-span-4">
            {{-- Form Ubah Status --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Perbarui Status Penanganan</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Perubahan status dicatat bersama identitas Anda pada riwayat kendala dan Audit Log.
                </p>

                <form method="POST" action="{{ route('admin.alerts.status', $alert) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status-select" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Status Penanganan</label>
                        <select id="status-select"
                                name="status"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $alert->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status-note" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Catatan Investigasi / Penyelesaian (Opsional)</label>
                        <textarea id="status-note"
                                  name="note"
                                  rows="4"
                                  maxlength="2000"
                                  placeholder="Jelaskan akar masalah, tindakan perbaikan, atau alasan penutupan..."
                                  class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">{{ old('note') }}</textarea>
                    </div>

                    <button type="submit"
                            class="inline-flex min-h-[40px] w-full items-center justify-center rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
                        Simpan Perubahan Status
                    </button>
                </form>
            </section>

            {{-- Form Tambah Catatan Saja --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Tambah Catatan Penanganan</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Catat progres pemeriksaan tanpa mengubah status kendala saat ini.
                </p>

                <form method="POST" action="{{ route('admin.alerts.notes', $alert) }}" class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label for="only-note" class="sr-only">Catatan Penanganan</label>
                        <textarea id="only-note"
                                  name="note"
                                  rows="3"
                                  required
                                  minlength="3"
                                  maxlength="2000"
                                  placeholder="Tulis catatan teknis atau tindak lanjut..."
                                  class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white"></textarea>
                    </div>

                    <button type="submit"
                            class="inline-flex min-h-[38px] w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-200 dark:hover:bg-[#27273A]">
                        Tambahkan Catatan
                    </button>
                </form>
            </section>

            {{-- Kebijakan Retensi & Integritas --}}
            <section class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-4 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                <p class="font-semibold text-slate-900 dark:text-white">Integritas Riwayat Kendala</p>
                <p class="mt-1 leading-relaxed">
                    Riwayat kendala tidak menyediakan penghapusan sembarangan. Gunakan status <strong>Tidak Memerlukan Tindakan</strong> beserta catatan bila kendala telah diverifikasi tidak berdampak atau duplikat.
                </p>
            </section>
        </div>
    </div>
</div>
@endsection
