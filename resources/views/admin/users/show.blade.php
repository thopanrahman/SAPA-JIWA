@extends('layouts.app')

@section('title', 'Detail Akun: ' . $user->name . ' | SAPA JIWA')
@section('topbar_title', 'Detail Akun Pengguna')

@php
    use App\Services\AuditPresenter;

    $canToggleStatus = $user->role !== 'system_admin' && $user->user_id !== auth()->user()->user_id;
    $latestConsent = $user->privacyConsents->first();
    $rosterMismatch = false;
    if ($user->isStudent() && $user->roster) {
        $rosterMismatch = ($user->roster->student_status === 'active' && ! $user->is_active)
            || ($user->roster->student_status !== 'active' && $user->is_active);
    }
@endphp

@section('content')
<div class="space-y-6" x-data="adminUserDetailPage" @keydown.escape.window="closeConfirm">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.users.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Manajemen Pengguna</a>
        <span aria-hidden="true">/</span>
        <span class="truncate font-semibold text-slate-800 dark:text-slate-200">{{ $user->name }}</span>
    </nav>

    {{-- Header Identitas Akun & Aksi Status --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#EDE5FA] font-heading text-xl font-bold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h1 class="font-heading text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">{{ $user->name }}</h1>
                    <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $user->email }} | ID #{{ $user->user_id }}</p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <span class="rounded-md px-2.5 py-0.5 text-xs font-semibold {{ match ($user->role) {
                            'system_admin' => 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200',
                            'counselor' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200',
                        } }}">
                            {{ AuditPresenter::roleLabel($user->role) }}
                        </span>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300' }}">
                            {{ $user->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.audit.index', ['actor_id' => $user->user_id]) }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-200">
                    Telusuri di Audit Log
                </a>

                @if ($canToggleStatus)
                    <button type="button"
                            @click="openConfirm"
                            class="inline-flex min-h-[40px] items-center rounded-xl border px-4 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 {{ $user->is_active ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 focus-visible:ring-rose-500 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 focus-visible:ring-emerald-500 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300' }}">
                        {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                    </button>
                @endif
            </div>
        </div>

        @if ($rosterMismatch)
            <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200" role="status">
                <strong>Ketidaksesuaian terdeteksi:</strong> status akun ({{ $user->is_active ? 'Aktif' : 'Nonaktif' }}) berbeda dengan status roster siswa ({{ $user->roster->student_status }}). Periksa data roster terkait untuk menyelaraskan akses.
            </div>
        @endif

        {{-- Grid Metadata Teknis Akun --}}
        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4 dark:border-[#27273A]">
            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Verifikasi Email</span>
                <p class="mt-1 text-xs font-bold text-slate-900 dark:text-white">
                    {{ $user->email_verified_at ? 'Terverifikasi (' . $user->email_verified_at->format('d/m/Y') . ')' : 'Belum Terverifikasi' }}
                </p>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Wajib Ganti Password</span>
                <p class="mt-1 text-xs font-bold text-slate-900 dark:text-white">
                    {{ $user->must_change_password ? 'Ya (Password Awal)' : 'Tidak' }}
                </p>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Login Terakhir</span>
                <p class="mt-1 font-mono text-xs font-bold text-slate-900 dark:text-white">
                    {{ $user->last_seen_at ? $user->last_seen_at->format('d/m/Y H:i') : 'Belum tercatat' }}
                </p>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Persetujuan Privasi</span>
                <p class="mt-1 text-xs font-bold text-slate-900 dark:text-white">
                    @if ($latestConsent)
                        Versi {{ $latestConsent->policy_version }} ({{ $latestConsent->accepted_at?->format('d/m/Y') }})
                    @else
                        Belum menyetujui
                    @endif
                </p>
            </div>
        </div>

        {{-- Identitas Spesifik Peran --}}
        <div class="mt-4 rounded-lg border border-slate-100 bg-slate-50/80 p-4 text-xs dark:border-[#27273A] dark:bg-[#14121F]">
            @if ($user->isStudent())
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold text-slate-900 dark:text-white">Keterhubungan Roster Siswa</p>
                        @if ($user->roster)
                            <p class="mt-1 text-slate-600 dark:text-slate-300">
                                Nama Resmi: <strong>{{ $user->roster->student_name }}</strong> |
                                NIS: <span class="font-mono font-semibold text-[#7138D3] dark:text-purple-300">{{ $user->roster->nis }}</span> |
                                Kelas: <strong>{{ $user->roster->schoolClass?->class_name ?? '-' }}</strong> ({{ $user->roster->schoolClass?->academic_year ?? '-' }}) |
                                Status Roster: <strong>{{ $user->roster->student_status }}</strong>
                            </p>
                        @else
                            <p class="mt-1 text-amber-700 dark:text-amber-300">Akun siswa ini tidak tertaut pada baris roster mana pun.</p>
                        @endif
                    </div>
                    @if ($user->roster)
                        <a href="{{ route('admin.rosters.show', $user->roster) }}"
                           class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-purple-300">
                            Buka Detail Roster
                        </a>
                    @endif
                </div>
            @elseif ($user->isCounselor())
                <p class="font-semibold text-slate-900 dark:text-white">Identitas Kepegawaian Guru BK</p>
                <p class="mt-1 text-slate-600 dark:text-slate-300">
                    NIP: <span class="font-mono font-semibold text-slate-900 dark:text-white">{{ $user->nip ?? 'Belum diisi' }}</span> |
                    Nomor Telepon: <strong>{{ $user->phone_number ?? '-' }}</strong> |
                    Terdaftar sejak: <span class="font-mono">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                </p>
            @else
                <p class="font-semibold text-slate-900 dark:text-white">Informasi Akun Pengelola Sistem</p>
                <p class="mt-1 text-slate-600 dark:text-slate-300">
                    Nomor Telepon: <strong>{{ $user->phone_number ?? '-' }}</strong> |
                    Terdaftar sejak: <span class="font-mono">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</span>.
                    Akun Pengelola tidak dapat dinonaktifkan melalui panel ini.
                </p>
            @endif
        </div>
    </section>

    {{-- Tab Riwayat Audit Terkait Akun --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 dark:border-[#27273A]">
            <div class="flex items-center gap-2" role="tablist">
                <button type="button"
                        role="tab"
                        :aria-selected="targetTabSelected"
                        @click="selectTargetTab"
                        class="min-h-[36px] rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="targetTabClass">
                    Perubahan pada Akun Ini ({{ $auditLogs->count() }})
                </button>
                <button type="button"
                        role="tab"
                        :aria-selected="actorTabSelected"
                        @click="selectActorTab"
                        class="min-h-[36px] rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="actorTabClass">
                    Aktivitas oleh Pengguna Ini ({{ $actorActivityLogs->count() }})
                </button>
            </div>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">Menampilkan hingga 15 entri terbaru</span>
        </div>

        {{-- Tab 1: Target Akun Ini --}}
        <div x-show="isTargetTab" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tindakan</th>
                        <th class="px-4 py-3">Ringkasan Perubahan</th>
                        <th class="px-5 py-3 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($auditLogs as $log)
                        @php $diffs = AuditPresenter::extractDiff($log->metadata); @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">
                                {{ $log->actor?->name ?? 'Sistem Otomatis' }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->action }}</p>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-600 dark:text-slate-300">
                                @if ($diffs !== [])
                                    @foreach ($diffs as $diff)
                                        <div>{{ $diff['field'] }}: <span class="text-slate-500">{{ $diff['before'] }}</span> -> <strong class="text-slate-900 dark:text-white">{{ $diff['after'] }}</strong></div>
                                    @endforeach
                                @elseif (! empty($log->metadata))
                                    <code class="font-mono text-[11px]">{{ json_encode($log->metadata) }}</code>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    {{ $log->result ?? 'success' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada riwayat perubahan pada akun ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tab 2: Aktivitas oleh Pengguna Ini --}}
        <div x-show="isActorTab" x-cloak class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Tindakan</th>
                        <th class="px-4 py-3">Objek Terdampak</th>
                        <th class="px-5 py-3 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($actorActivityLogs as $log)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->action }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                {{ $log->target_type ?? '-' }}@if ($log->target_id)#{{ $log->target_id }}@endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    {{ $log->result ?? 'success' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Pengguna ini belum memiliki catatan aktivitas di audit log.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Konfirmasi Perubahan Status Akun (Tindakan Sensitif) --}}
    @if ($canToggleStatus)
        <div x-show="confirmToggle"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="toggle-user-title"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
            <div @click.away="closeConfirm"
                 class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 id="toggle-user-title" class="font-heading text-lg font-bold text-slate-900 dark:text-white">
                    {{ $user->is_active ? 'Konfirmasi Penonaktifan Akun' : 'Konfirmasi Pengaktifan Akun' }}
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Anda akan {{ $user->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun
                    <strong>{{ $user->name }}</strong> (<span class="font-mono">{{ $user->email }}</span>).
                </p>
                <div class="mt-3 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                    @if ($user->is_active)
                        Pengguna tidak akan dapat masuk ke SAPA JIWA setelah dinonaktifkan. Data dan riwayat tidak dihapus. Tindakan ini akan dicatat di Audit Log.
                    @else
                        Pengguna akan kembali diizinkan masuk sesuai perannya. Tindakan ini akan dicatat di Audit Log.
                    @endif
                </div>

                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button"
                            @click="closeConfirm"
                            class="min-h-[40px] rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                        Batal
                    </button>
                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                        @csrf
                        <button type="submit"
                                class="min-h-[40px] rounded-xl px-4 py-2 text-xs font-semibold text-white transition {{ $user->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                            {{ $user->is_active ? 'Ya, Nonaktifkan Akun' : 'Ya, Aktifkan Akun' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
