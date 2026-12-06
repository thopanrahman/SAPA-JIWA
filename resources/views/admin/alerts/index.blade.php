@extends('layouts.app')

@section('title', 'Pusat Notifikasi Kendala | SAPA JIWA')
@section('topbar_title', 'Pusat Notifikasi Kendala')

@php
    use App\Models\SystemAlert;

    $severityBadge = static fn (string $sev): string => match ($sev) {
        SystemAlert::SEVERITY_CRITICAL => 'bg-rose-100 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:ring-rose-800/60',
        SystemAlert::SEVERITY_HIGH => 'bg-orange-100 text-orange-800 ring-1 ring-orange-200 dark:bg-orange-950/70 dark:text-orange-200 dark:ring-orange-800/60',
        SystemAlert::SEVERITY_MEDIUM => 'bg-amber-100 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:ring-amber-800/60',
        default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700',
    };

    $statusBadge = static fn (string $st): string => match ($st) {
        SystemAlert::STATUS_NEW => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-800/60',
        SystemAlert::STATUS_INVESTIGATING => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:ring-sky-800/60',
        SystemAlert::STATUS_IN_PROGRESS => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-800/60',
        SystemAlert::STATUS_RESOLVED => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/60',
        default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300 dark:ring-slate-700',
    };
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                Pusat Notifikasi Kendala
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pemantauan gangguan teknis otomatis dan laporan kendala manual dari Siswa serta Guru BK. Setiap pemeriksaan dan perubahan status dicatat dalam Audit Log.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($summary['unread'] > 0)
                <form method="POST" action="{{ route('admin.alerts.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                        <span>Tandai Semua Dibaca ({{ $summary['unread'] }})</span>
                    </button>
                </form>
            @endif

            <a href="{{ route('admin.audit.index', ['category' => 'alerts']) }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <span>Jejak Audit Kendala</span>
            </a>
        </div>
    </div>

    {{-- Strip Ringkasan Operasional --}}
    <section aria-label="Ringkasan notifikasi kendala" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <a href="{{ route('admin.alerts.index') }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Kendala</span>
            <p class="font-heading mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $summary['total'] }}</p>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">{{ $summary['unread'] }} belum dibaca</p>
        </a>

        <a href="{{ route('admin.alerts.index', ['status' => 'new']) }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kendala Baru</span>
            <p class="font-heading mt-2 text-2xl font-bold tabular-nums {{ $summary['new'] > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-white' }}">{{ $summary['new'] }}</p>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Menunggu pemeriksaan</p>
        </a>

        <a href="{{ route('admin.alerts.index', ['status' => 'open', 'sort' => 'severity_desc']) }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Critical &amp; High Aktif</span>
            <p class="font-heading mt-2 text-2xl font-bold tabular-nums {{ $summary['critical_high'] > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-white' }}">{{ $summary['critical_high'] }}</p>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Prioritas utama</p>
        </a>

        <a href="{{ route('admin.alerts.index', ['status' => 'in_progress']) }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Sedang Ditangani</span>
            <p class="font-heading mt-2 text-2xl font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ $summary['in_handling'] }}</p>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Diperiksa / diproses</p>
        </a>

        <a href="{{ route('admin.alerts.index', ['status' => 'resolved']) }}"
           class="col-span-2 rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 sm:col-span-1 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Selesai</span>
            <p class="font-heading mt-2 text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $summary['resolved'] }}</p>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Terselesaikan</p>
        </a>
    </section>

    {{-- Panel Pencarian & Filter Multi-Dimensi --}}
    <section aria-label="Filter notifikasi kendala" class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.alerts.index') }}" class="space-y-3">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="filter-q" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Pencarian</label>
                    <input id="filter-q"
                           type="search"
                           name="q"
                           value="{{ $filters['q'] }}"
                           placeholder="Kode referensi, judul, fitur, rute, atau referensi log..."
                           class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                </div>

                <div>
                    <label for="filter-severity" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Keparahan</label>
                    <select id="filter-severity" name="severity"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="">Semua Keparahan</option>
                        @foreach ($severities as $key => $label)
                            <option value="{{ $key }}" @selected($filters['severity'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Status Penanganan</label>
                    <select id="filter-status" name="status"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="">Semua Status</option>
                        <option value="open" @selected($filters['status'] === 'open')>Masih Terbuka (Belum Selesai)</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div>
                    <label for="filter-category" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Kategori</label>
                    <select id="filter-category" name="category"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-source" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Sumber</label>
                    <select id="filter-source" name="source"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="">Semua Sumber</option>
                        <option value="automatic" @selected($filters['source'] === 'automatic')>Deteksi Otomatis</option>
                        <option value="manual" @selected($filters['source'] === 'manual')>Laporan Manual</option>
                    </select>
                </div>

                <div>
                    <label for="filter-role" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Role Terdampak</label>
                    <select id="filter-role" name="role"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="">Semua Role</option>
                        <option value="student" @selected($filters['role'] === 'student')>Siswa</option>
                        <option value="counselor" @selected($filters['role'] === 'counselor')>Guru BK</option>
                        <option value="system_admin" @selected($filters['role'] === 'system_admin')>Pengelola Sistem</option>
                        <option value="system" @selected($filters['role'] === 'system')>Sistem / Infrastruktur</option>
                    </select>
                </div>

                <div>
                    <label for="filter-from" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Dari Tanggal</label>
                    <input id="filter-from" type="date" name="from" value="{{ $filters['from'] }}"
                           class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                </div>

                <div>
                    <label for="filter-to" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Sampai Tanggal</label>
                    <input id="filter-to" type="date" name="to" value="{{ $filters['to'] }}"
                           class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                </div>

                <div>
                    <label for="filter-sort" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Urutan</label>
                    <select id="filter-sort" name="sort"
                            class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-white">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
                        <option value="severity_desc" @selected($filters['sort'] === 'severity_desc')>Keparahan Tertinggi</option>
                        <option value="occurrences_desc" @selected($filters['sort'] === 'occurrences_desc')>Kejadian Terbanyak</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-[#27273A]">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <strong class="text-slate-800 dark:text-slate-100">{{ $alerts->total() }}</strong> catatan kendala
                    @if ($activeFilterCount > 0)
                        ({{ $activeFilterCount }} filter aktif)
                    @endif
                </p>
                <div class="flex items-center gap-2">
                    @if ($activeFilterCount > 0 || $filters['sort'] !== 'latest')
                        <a href="{{ route('admin.alerts.index') }}"
                           class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                            class="inline-flex min-h-[36px] items-center rounded-lg bg-[#7138D3] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Daftar Kendala: Tabel Desktop --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/70 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Kendala &amp; Referensi</th>
                        <th class="px-4 py-3">Keparahan</th>
                        <th class="px-4 py-3">Kategori &amp; Fitur</th>
                        <th class="px-4 py-3">Role / Pelapor</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Terakhir Terjadi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($alerts as $alert)
                        <tr class="transition hover:bg-slate-50/70 dark:hover:bg-[#252538]/60 {{ ! $alert->isRead() ? 'bg-purple-50/30 dark:bg-purple-950/15' : '' }}">
                            <td class="max-w-sm px-5 py-3.5">
                                <div class="flex items-center gap-1.5">
                                    @if (! $alert->isRead())
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#7138D3]" title="Belum dibaca"></span>
                                    @endif
                                    <span class="font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ $alert->reference_code }}</span>
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $alert->source === SystemAlert::SOURCE_AUTOMATIC ? 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300' : 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200' }}">
                                        {{ $alert->sourceLabel() }}
                                    </span>
                                    @if ($alert->occurrence_count > 1)
                                        <span class="rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white dark:bg-slate-100 dark:text-slate-900" title="Jumlah kejadian terdeduplikasi">
                                            {{ $alert->occurrence_count }}x
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('admin.alerts.show', $alert) }}"
                                   class="mt-1 block font-semibold text-slate-900 hover:text-[#7138D3] dark:text-white dark:hover:text-purple-300">
                                    {{ $alert->title }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-md px-2 py-0.5 text-[11px] font-bold {{ $severityBadge($alert->severity) }}">
                                    {{ $alert->severityLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-200">{{ $alert->categoryLabel() }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $alert->feature_name }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-200">{{ $alert->roleLabel() }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $alert->reporter?->name ?? 'Otomatis' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge($alert->status) }}">
                                    {{ $alert->statusLabel() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                <p>{{ $alert->last_occurred_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                <p class="font-sans text-[10px] text-slate-400">{{ $alert->last_occurred_at?->diffForHumans() ?? '' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <a href="{{ route('admin.alerts.show', $alert) }}"
                                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#7138D3] transition hover:border-purple-300 hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-purple-300 dark:hover:bg-[#27273A]">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                Tidak ada kendala yang cocok dengan kriteria pencarian atau belum ada insiden yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar Kendala: Kartu Mobile --}}
        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($alerts as $alert)
                <div class="p-4 {{ ! $alert->isRead() ? 'bg-purple-50/30 dark:bg-purple-950/15' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex rounded-md px-2 py-0.5 text-[10px] font-bold {{ $severityBadge($alert->severity) }}">
                                {{ $alert->severityLabel() }}
                            </span>
                            <span class="font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ $alert->reference_code }}</span>
                            @if ($alert->occurrence_count > 1)
                                <span class="rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white dark:bg-slate-100 dark:text-slate-900">{{ $alert->occurrence_count }}x</span>
                            @endif
                        </div>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $statusBadge($alert->status) }}">
                            {{ $alert->statusLabel() }}
                        </span>
                    </div>
                    <a href="{{ route('admin.alerts.show', $alert) }}"
                       class="mt-2 block text-sm font-semibold text-slate-900 hover:text-[#7138D3] dark:text-white">
                        {{ $alert->title }}
                    </a>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ $alert->categoryLabel() }} | {{ $alert->feature_name }} | {{ $alert->roleLabel() }}
                    </p>
                    <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                        <span class="font-mono">{{ $alert->last_occurred_at?->format('d/m/Y H:i') ?? '-' }}</span>
                        <a href="{{ route('admin.alerts.show', $alert) }}" class="font-semibold text-[#7138D3] dark:text-purple-300">
                            Periksa Detail
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada kendala yang tercatat.
                </div>
            @endforelse
        </div>

        @if ($alerts->hasPages())
            <div class="border-t border-slate-100 px-5 py-3 dark:border-[#27273A]">
                {{ $alerts->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
