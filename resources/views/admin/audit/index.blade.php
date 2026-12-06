@extends('layouts.app')

@section('title', 'Audit Log Sistem | SAPA JIWA')
@section('topbar_title', 'Audit Log Sistem')

@php
    use App\Services\AuditPresenter;

    $hasFilters = $search !== '' || $action !== '' || $category !== '' || $role !== '' || $result !== '' || $actorParam !== '' || $from !== '' || $to !== '';
    $todayStr = now()->toDateString();
    $last7Str = now()->subDays(7)->toDateString();
    $last30Str = now()->subDays(30)->toDateString();
@endphp

@section('content')
<div class="space-y-6" x-data="auditLogPage" @keydown.escape.window="closeDrawer">
    {{-- Header & Status Integritas Audit --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Audit Log Sistem
                </h1>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700">
                    Append-Only (Hanya Baca)
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pusat investigasi aktivitas pengguna dan administrator. Dilindungi trigger PostgreSQL agar tidak dapat diubah atau dihapus.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.audit.ledger') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]">
                <span>Buka Deletion Ledger</span>
            </a>
        </div>
    </div>

    {{-- Ringkasan Audit Aktual --}}
    <section aria-label="Ringkasan jumlah log audit" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Entri Audit</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($stats['total_all'], 0, ',', '.') }}</p>
        </div>
        <a href="{{ route('admin.audit.index', ['from' => $todayStr, 'to' => $todayStr]) }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Aktivitas Hari Ini</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-[#7138D3] dark:text-purple-300">{{ number_format($stats['today'], 0, ',', '.') }}</p>
        </a>
        <a href="{{ route('admin.audit.index', ['from' => $last7Str, 'to' => $todayStr]) }}"
           class="rounded-xl border border-slate-200/80 bg-white p-4 transition hover:border-[#7138D3]/50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">7 Hari Terakhir</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($stats['last_7_days'], 0, ',', '.') }}</p>
        </a>
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Status Non-Sukses</span>
            <p class="font-heading mt-1 text-2xl font-bold tabular-nums {{ $stats['non_success'] > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                {{ number_format($stats['non_success'], 0, ',', '.') }}
            </p>
        </div>
    </section>

    {{-- Panel Pencarian & Filter Investigasi --}}
    <section aria-label="Filter investigasi audit" class="rounded-xl border border-slate-200/80 bg-white p-4 sm:p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        {{-- Pintasan Rentang Waktu --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-[#27273A]">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="mr-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">Rentang cepat:</span>
                <a href="{{ route('admin.audit.index', array_merge(request()->except(['from', 'to', 'page']), ['from' => $todayStr, 'to' => $todayStr])) }}"
                   class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $from === $todayStr && $to === $todayStr ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                    Hari Ini
                </a>
                <a href="{{ route('admin.audit.index', array_merge(request()->except(['from', 'to', 'page']), ['from' => $last7Str, 'to' => $todayStr])) }}"
                   class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $from === $last7Str && $to === $todayStr ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                    7 Hari Terakhir
                </a>
                <a href="{{ route('admin.audit.index', array_merge(request()->except(['from', 'to', 'page']), ['from' => $last30Str, 'to' => $todayStr])) }}"
                   class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $from === $last30Str && $to === $todayStr ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                    30 Hari Terakhir
                </a>
                <a href="{{ route('admin.audit.index', array_merge(request()->except(['role', 'page']), ['role' => 'system_admin'])) }}"
                   class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $role === 'system_admin' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:text-slate-300' }}">
                    Hanya Pengelola
                </a>
            </div>
            @if ($hasFilters)
                <a href="{{ route('admin.audit.index') }}"
                   class="text-xs font-semibold text-rose-700 hover:underline dark:text-rose-300">
                    Reset semua filter
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.audit.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit="startFilter">
            {{-- Pencarian Kata Kunci --}}
            <div class="sm:col-span-2 lg:col-span-4">
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Pencarian Bebas
                </label>
                <input id="q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Nama pelaku, email, aksi, target, IP, atau perangkat..."
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            {{-- Kategori Aktivitas --}}
            <div class="lg:col-span-2">
                <label for="category" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Kategori
                </label>
                <select id="category" name="category"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $key => $meta)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Jenis Tindakan --}}
            <div class="lg:col-span-3">
                <label for="action" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Jenis Tindakan
                </label>
                <select id="action" name="action"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Tindakan</option>
                    @foreach ($availableActions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>
                            {{ AuditPresenter::actionLabel($act) }} ({{ $act }})
                        </option>
                    @endforeach
                    @if ($action !== '' && ! $availableActions->contains($action))
                        <option value="{{ $action }}" selected>{{ $action }}</option>
                    @endif
                </select>
            </div>

            {{-- Role Pelaku --}}
            <div class="lg:col-span-3">
                <label for="role" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Role Pelaku
                </label>
                <select id="role" name="role"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Role</option>
                    <option value="system_admin" @selected($role === 'system_admin')>Pengelola Sistem</option>
                    <option value="counselor" @selected($role === 'counselor')>Guru BK</option>
                    <option value="student" @selected($role === 'student')>Siswa</option>
                    <option value="system" @selected($role === 'system')>Sistem Otomatis</option>
                </select>
            </div>

            {{-- Pelaku Spesifik --}}
            <div class="lg:col-span-4">
                <label for="actor_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Pengguna / Aktor
                </label>
                <select id="actor_id" name="actor_id"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Pengguna</option>
                    <option value="system" @selected($actorParam === 'system')>Sistem Otomatis (Tanpa Aktor)</option>
                    @foreach ($actors as $actor)
                        <option value="{{ $actor->user_id }}" @selected($actorId === $actor->user_id)>
                            {{ $actor->name }} ({{ AuditPresenter::roleLabel($actor->role) }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Status Hasil --}}
            <div class="lg:col-span-2">
                <label for="result" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Status Hasil
                </label>
                <select id="result" name="result"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Hasil</option>
                    @foreach ($availableResults as $res)
                        <option value="{{ $res }}" @selected($result === $res)>{{ $res }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Dari Tanggal --}}
            <div class="lg:col-span-2">
                <label for="from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Dari Tanggal
                </label>
                <input id="from"
                       type="date"
                       name="from"
                       value="{{ $from }}"
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            {{-- Sampai Tanggal --}}
            <div class="lg:col-span-2">
                <label for="to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Sampai Tanggal
                </label>
                <input id="to"
                       type="date"
                       name="to"
                       value="{{ $to }}"
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
            </div>

            {{-- Tombol Saring --}}
            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit"
                        :disabled="loading"
                        class="min-h-[40px] w-full rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="filterButtonText">Saring Audit</span>
                </button>
            </div>
        </form>
    </section>

    {{-- Tabel Audit Log --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-[#27273A] dark:text-slate-400">
            <span>Menampilkan <strong class="text-slate-900 dark:text-white">{{ $logs->total() }}</strong> catatan aktivitas (urut terbaru)</span>
            <span class="text-[11px]">Mencatat alamat IP &amp; User-Agent sesuai proxy tepercaya (retensi audit 1 tahun, khusus Pengelola Sistem).</span>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5 whitespace-nowrap">Waktu</th>
                        <th class="px-4 py-3.5">Pelaku &amp; Role</th>
                        <th class="px-4 py-3.5">Kategori &amp; Tindakan</th>
                        <th class="px-4 py-3.5">Objek Terdampak</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Investigasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($logs as $log)
                        @php
                            $payload = AuditPresenter::toDetailPayload($log);
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <p class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">{{ $payload['occurred_at'] }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">#{{ $log->audit_log_id }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $payload['actor_name'] }}</p>
                                <span class="mt-0.5 inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ match ($payload['actor_role_key']) {
                                    'system_admin' => 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200',
                                    'counselor' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    'student' => 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300',
                                } }}">
                                    {{ $payload['actor_role'] }}
                                </span>
                                @if ($payload['ip_address'])
                                    <p class="mt-0.5 font-mono text-[10px] text-slate-500 dark:text-slate-400">IP: {{ $payload['ip_address'] }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $payload['action_label'] }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-[#7138D3] dark:bg-[#27273A] dark:text-purple-300">{{ $log->action }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $payload['category'] }}</span>
                                </p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-200">{{ $payload['target_type_label'] }}</p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $payload['target_type'] }}@if ($log->target_id)#{{ $log->target_id }}@endif
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $payload['is_failure'] ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                                    {{ $payload['result'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <button type="button"
                                        data-audit-payload="{{ json_encode($payload) }}"
                                        @click="openFromButton"
                                        class="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-[#7138D3] transition hover:border-purple-300 hover:bg-purple-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-purple-300 dark:hover:bg-[#27273A]">
                                    <span>Periksa</span>
                                    @if (count($payload['diffs']) > 0)
                                        <span class="rounded bg-[#EDE5FA] px-1 text-[10px] text-[#5B21B6] dark:bg-purple-950 dark:text-purple-200">Diff</span>
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">Tidak ada catatan audit yang cocok dengan filter.</p>
                                @if ($hasFilters)
                                    <a href="{{ route('admin.audit.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                                        Reset filter audit
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($logs as $log)
                @php $payload = AuditPresenter::toDetailPayload($log); @endphp
                <div class="space-y-2 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $payload['action_label'] }}</p>
                            <p class="font-mono text-[11px] text-[#7138D3] dark:text-purple-300">{{ $log->action }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $payload['is_failure'] ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                            {{ $payload['result'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        <strong>{{ $payload['actor_name'] }}</strong> ({{ $payload['actor_role'] }})
                    </p>
                    <div class="flex items-center justify-between pt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        <span class="font-mono">{{ $payload['occurred_at'] }}</span>
                        <button type="button"
                                data-audit-payload="{{ json_encode($payload) }}"
                                @click="openFromButton"
                                class="inline-flex min-h-[36px] items-center rounded-lg bg-[#EDE5FA] px-3 py-1 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                            Periksa Detail
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada log aktivitas ditemukan.
                </div>
            @endforelse
        </div>
    </section>

    @if ($logs->hasPages())
        <div>{{ $logs->links() }}</div>
    @endif

    {{-- Slide-Over Panel Investigasi Detail Aktivitas (Escape-closable) --}}
    <div x-show="hasSelected"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="audit-drawer-title"
         class="fixed inset-0 z-50 flex justify-end bg-slate-950/65 backdrop-blur-xs">
        <div class="fixed inset-0" @click="closeDrawer" aria-hidden="true"></div>

        <div class="relative z-10 flex h-full w-full max-w-xl flex-col bg-white shadow-2xl dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-[#27273A]">
                <div>
                    <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400" x-text="logIdLabel"></p>
                    <h2 id="audit-drawer-title" class="font-heading text-base font-bold text-slate-900 dark:text-white" x-text="actionLabel"></h2>
                </div>
                <button type="button"
                        @click="closeDrawer"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:text-slate-400 dark:hover:bg-[#27273A] dark:hover:text-white"
                        aria-label="Tutup panel detail audit">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5 text-xs" x-show="hasSelected">
                {{-- Ringkasan 5W1H Audit --}}
                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Waktu Kejadian</dt>
                        <dd class="mt-1 font-mono font-semibold text-slate-900 dark:text-white" x-text="occurredAt"></dd>
                        <dd class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400" x-text="occurredRelative"></dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Hasil</dt>
                        <dd class="mt-1">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                  :class="resultBadgeClass"
                                  x-text="resultLabel"></span>
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 sm:col-span-2 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pelaku (Siapa)</dt>
                        <dd class="mt-1 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold text-slate-900 dark:text-white" x-text="actorName"></span>
                                <span class="ml-1.5 rounded bg-[#EDE5FA] px-1.5 py-0.5 text-[10px] font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200" x-text="actorRole"></span>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400" x-show="hasActorEmail" x-text="actorEmail"></p>
                            </div>
                            <a x-show="hasActorUrl"
                               :href="actorUrl"
                               class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300">
                                Detail Akun
                            </a>
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 sm:col-span-2 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tindakan &amp; Objek Terdampak</dt>
                        <dd class="mt-1 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-semibold text-[#7138D3] dark:text-purple-300" x-text="actionCode"></p>
                                <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                    Kategori: <strong x-text="category"></strong> |
                                    Objek: <strong x-text="targetTypeLabel"></strong>
                                    <span class="font-mono text-slate-500" x-show="hasTargetId" x-text="targetIdLabel"></span>
                                </p>
                            </div>
                            <a x-show="hasTargetUrl"
                               :href="targetUrl"
                               class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300">
                                Buka Objek
                            </a>
                        </dd>
                    </div>

                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 sm:col-span-2 dark:border-[#27273A] dark:bg-[#14121F]">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Asal Jaringan &amp; Perangkat</dt>
                        <dd class="mt-1 space-y-1 text-slate-700 dark:text-slate-300">
                            <p>
                                <span class="text-slate-500 dark:text-slate-400">Alamat IP:</span>
                                <span class="ml-1 font-mono font-semibold text-slate-900 dark:text-white" x-text="ipAddressLabel"></span>
                            </p>
                            <p class="break-words">
                                <span class="text-slate-500 dark:text-slate-400">User-Agent:</span>
                                <span class="ml-1 font-mono text-[11px] text-slate-800 dark:text-slate-200" x-text="userAgentLabel"></span>
                            </p>
                        </dd>
                    </div>
                </dl>

                {{-- Perbandingan Sebelum & Sesudah --}}
                <div x-show="hasDiffs">
                    <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        Perubahan Sebelum &amp; Sesudah
                    </h3>
                    <div class="mt-2 overflow-hidden rounded-lg border border-slate-200 dark:border-[#27273A]">
                        <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                            <thead class="bg-slate-50 text-left text-[10px] font-semibold uppercase text-slate-500 dark:bg-[#14121F] dark:text-slate-400">
                                <tr>
                                    <th class="px-3 py-2">Bidang</th>
                                    <th class="px-3 py-2">Sebelum</th>
                                    <th class="px-3 py-2">Sesudah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                                <template x-for="diff in diffs" :key="diff.field">
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-800 dark:text-slate-200" x-text="diff.field"></td>
                                        <td class="px-3 py-2 font-mono text-rose-700 dark:text-rose-300" x-text="diff.before"></td>
                                        <td class="px-3 py-2 font-mono text-emerald-700 dark:text-emerald-300" x-text="diff.after"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Metadata JSON Non-Sensitif --}}
                <div>
                    <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        Metadata Non-Sensitif (JSON)
                    </h3>
                    <template x-if="hasMetadata">
                        <pre class="mt-2 max-h-64 overflow-auto rounded-xl bg-slate-900 p-4 font-mono text-[11px] leading-relaxed text-purple-200"
                             x-text="formattedMetadata"></pre>
                    </template>
                    <template x-if="noMetadata">
                        <p class="mt-2 rounded-lg border border-slate-100 bg-slate-50 p-3 text-slate-500 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-400">
                            Tidak ada metadata tambahan yang dicatat pada peristiwa ini.
                        </p>
                    </template>
                    <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Sesuai kebijakan privasi SAPA JIWA, password, token rahasia, serta isi keluhan dan pesan chat tidak pernah disimpan di audit log.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 px-6 py-3.5 text-[11px] text-slate-500 dark:border-[#27273A] dark:text-slate-400">
                <span>Riwayat audit bersifat permanen (read-only).</span>
                <button type="button"
                        @click="closeDrawer"
                        class="min-h-[38px] rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white hover:bg-[#5B21B6]">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
