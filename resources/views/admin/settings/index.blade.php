@extends('layouts.app')

@section('title', 'Pengaturan & Konfigurasi Sistem | SAPA JIWA')
@section('topbar_title', 'Pengaturan Sistem')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Pengaturan &amp; Konfigurasi Teknis Sistem
                </h1>
                <span class="rounded-full bg-[#EDE5FA] px-2.5 py-0.5 text-[11px] font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                    Operasional Dinamis + Server Read-Only
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Kelola parameter operasional yang aman melalui dashboard (tercatat di Audit Log) dan pantau konfigurasi server yang tetap terlindungi di environment.
            </p>
        </div>
    </div>

    {{-- BAGIAN 1: PENGATURAN OPERASIONAL DINAMIS (EDITABLE & AUDITED) --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-5 sm:p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-lg font-bold text-slate-900 dark:text-white">Pengaturan Operasional Dinamis</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Hanya parameter non-rahasia dengan batas validasi aman yang dapat diubah di sini. Setiap perubahan dicatat lengkap (sebelum &amp; sesudah) pada Audit Log.
                </p>
            </div>
            <a href="{{ route('admin.audit.index', ['category' => 'settings']) }}"
               class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                Riwayat Perubahan Pengaturan
            </a>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-5 space-y-6">
            @csrf
            @method('PUT')

            {{-- Grup Upload Lampiran --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Batas Unggahan Lampiran</h3>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach (['upload_max_file_mb', 'upload_max_files'] as $key)
                        @php $meta = $settingsSchema[$key]; @endphp
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                            <label for="setting-{{ $key }}" class="block text-xs font-semibold text-slate-900 dark:text-white">
                                {{ $meta['label'] }}
                            </label>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</p>
                            <input id="setting-{{ $key }}"
                                   type="number"
                                   name="{{ $key }}"
                                   min="{{ $meta['min'] }}"
                                   max="{{ $meta['max'] }}"
                                   value="{{ old($key, $settingsValues[$key]) }}"
                                   required
                                   class="mt-2 block w-36 rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-white">
                            <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                Rentang aman: {{ $meta['min'] }}–{{ $meta['max'] }} | {{ $meta['restart_note'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Grup Kebijakan & Jadwal Backup --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Retensi &amp; Jadwal Backup</h3>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach (['backup_daily_retention_days', 'backup_monthly_retention_months'] as $key)
                        @php $meta = $settingsSchema[$key]; @endphp
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                            <label for="setting-{{ $key }}" class="block text-xs font-semibold text-slate-900 dark:text-white">
                                {{ $meta['label'] }}
                            </label>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</p>
                            <input id="setting-{{ $key }}"
                                   type="number"
                                   name="{{ $key }}"
                                   min="{{ $meta['min'] }}"
                                   max="{{ $meta['max'] }}"
                                   value="{{ old($key, $settingsValues[$key]) }}"
                                   required
                                   class="mt-2 block w-36 rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-white">
                            <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                Rentang aman: {{ $meta['min'] }}–{{ $meta['max'] }} | {{ $meta['restart_note'] }}
                            </p>
                        </div>
                    @endforeach

                    @php $schedMeta = $settingsSchema['backup_schedule_time']; @endphp
                    <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                        <label for="setting-backup_schedule_time" class="block text-xs font-semibold text-slate-900 dark:text-white">
                            {{ $schedMeta['label'] }}
                        </label>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $schedMeta['description'] }}</p>
                        <input id="setting-backup_schedule_time"
                               type="time"
                               name="backup_schedule_time"
                               value="{{ old('backup_schedule_time', $settingsValues['backup_schedule_time']) }}"
                               required
                               class="mt-2 block w-36 rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-white">
                        <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $schedMeta['restart_note'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Grup Notifikasi Operasional & Kapasitas --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Notifikasi Operasional &amp; Ambang Kapasitas</h3>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach (['backup_missed_threshold_hours', 'backup_storage_warning_percent', 'alerts_dedup_window_minutes'] as $key)
                        @php $meta = $settingsSchema[$key]; @endphp
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                            <label for="setting-{{ $key }}" class="block text-xs font-semibold text-slate-900 dark:text-white">
                                {{ $meta['label'] }}
                            </label>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</p>
                            <input id="setting-{{ $key }}"
                                   type="number"
                                   name="{{ $key }}"
                                   min="{{ $meta['min'] }}"
                                   max="{{ $meta['max'] }}"
                                   value="{{ old($key, $settingsValues[$key]) }}"
                                   required
                                   class="mt-2 block w-36 rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-white">
                            <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                Rentang aman: {{ $meta['min'] }}–{{ $meta['max'] }} | {{ $meta['restart_note'] }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach (['alerts_notify_missed_backup', 'alerts_notify_storage_warning'] as $key)
                        @php $meta = $settingsSchema[$key]; @endphp
                        <label class="flex items-start gap-3 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5 text-xs dark:border-[#27273A] dark:bg-[#14121F]">
                            <input type="checkbox"
                                   name="{{ $key }}"
                                   value="1"
                                   @checked((bool) old($key, $settingsValues[$key]))
                                   class="mt-0.5 rounded border-slate-300 text-[#7138D3] focus:ring-[#7C3AED]">
                            <span>
                                <span class="block font-semibold text-slate-900 dark:text-white">{{ $meta['label'] }}</span>
                                <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Catatan: Pengaturan di atas tidak menyentuh berkas <code class="font-mono">.env</code> dan tidak dapat mengubah kredensial atau kunci enkripsi server.
                </p>
                <button type="submit"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
                    Simpan Pengaturan Operasional
                </button>
            </div>
        </form>
    </section>

    {{-- BAGIAN 2: KONFIGURASI TEKNIS SERVER (READ-ONLY) --}}
    <div class="flex items-center gap-2.5 pt-2">
        <h2 class="font-heading text-lg font-bold text-slate-900 dark:text-white">Konfigurasi Teknis Server</h2>
        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700">
            Read-Only (Berbasis Server Config)
        </span>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-600 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300" role="note">
        Parameter keamanan inti di bawah (<code class="font-mono">APP_KEY</code>, kredensial database, trusted proxy, TLS, kunci enkripsi backup, dan secret SMTP/Reverb) hanya dikelola melalui berkas konfigurasi server dan tidak pernah dapat diubah lewat antarmuka web. Perubahan konfigurasi server memerlukan pembaruan <code class="font-mono">php artisan config:cache</code> atau restart layanan terkait.
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- 1. Kebijakan Keamanan & Autentikasi --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h3 class="font-heading text-base font-bold text-slate-900 dark:text-white">Keamanan &amp; Autentikasi</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Aturan password, batas sesi, dan rate limiting login.</p>

            <dl class="mt-4 divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Panjang Minimum Password</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $passwordPolicy['min_length'] }} karakter (maks {{ $passwordPolicy['max_bytes'] }} byte bcrypt)</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Batas Sesi Idle</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $sessionPolicy['idle_minutes'] }} menit</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Batas Sesi Absolut (Pengelola)</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $sessionPolicy['admin_hours'] }} jam</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Batas Sesi Absolut (Siswa / Guru BK)</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $sessionPolicy['student_hours'] }} jam / {{ $sessionPolicy['counselor_hours'] }} jam</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Rate Limit Login Progresif</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">
                        {{ $throttlePolicy['failures_per_stage'] }} gagal -> kunci {{ implode(' / ', $throttlePolicy['lock_minutes']) }} menit
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Cookie Sesi</dt>
                    <dd class="font-mono text-slate-800 dark:text-slate-200">
                        driver={{ $sessionPolicy['driver'] }}, HttpOnly={{ $sessionPolicy['http_only'] ? 'Ya' : 'Tidak' }}, SameSite={{ $sessionPolicy['same_site'] }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Pemindai Malware Lampiran (ClamAV)</dt>
                    <dd class="font-mono text-right text-slate-800 dark:text-slate-200">
                        @if ($clamavPolicy['enabled'])
                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">Aktif ({{ $clamavPolicy['transport'] }}, Fail-Closed, {{ $clamavPolicy['infected_action'] }})</span>
                        @elseif ($clamavPolicy['bypass_non_prod'])
                            <span class="font-semibold text-amber-700 dark:text-amber-300">Nonaktif (Bypass Non-Produksi)</span>
                        @else
                            <span class="font-semibold text-amber-700 dark:text-amber-300">Nonaktif (Fail-Closed: Unggahan Ditolak)</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- 2. Kebijakan Privasi & Tata Kelola Data --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h3 class="font-heading text-base font-bold text-slate-900 dark:text-white">Privasi &amp; Tata Kelola Retensi</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Kepatuhan persetujuan privasi dan aturan masa simpan data.</p>

            <dl class="mt-4 divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Versi Kebijakan Privasi Aktif</dt>
                    <dd class="font-mono font-semibold text-[#7138D3] dark:text-purple-300">v{{ $policyVersion }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Persetujuan Pengguna Aktif (v{{ $policyVersion }})</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">
                        {{ $consentedActiveUsers }} / {{ $totalActiveUsers }} akun
                        @if ($pendingConsentUsers > 0)
                            <span class="ml-1 text-amber-700 dark:text-amber-300">({{ $pendingConsentUsers }} belum)</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Retensi Data Pascakelulusan</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $governancePolicy['retention_years'] }} tahun (hapus manual Guru BK)</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Masa Berlaku Kode Aktivasi</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $governancePolicy['activation_ttl_days'] }} hari ({{ $governancePolicy['activation_length'] }} karakter)</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Retensi Backup Harian / Bulanan</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $governancePolicy['backup_daily_days'] }} hari / {{ $governancePolicy['backup_monthly_months'] }} bulan</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Audit Log</dt>
                    <dd class="font-semibold text-emerald-700 dark:text-emerald-300">Append-Only + IP &amp; User-Agent (Trigger PostgreSQL)</dd>
                </div>
            </dl>
        </section>

        {{-- 3. Informasi Runtime Non-Sensitif --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h3 class="font-heading text-base font-bold text-slate-900 dark:text-white">Lingkungan Runtime Aplikasi</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Ringkasan teknis non-sensitif server aplikasi.</p>

            <dl class="mt-4 divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Lingkungan (APP_ENV)</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $runtimeInfo['app_env'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Mode Debug (APP_DEBUG)</dt>
                    <dd>
                        <span class="rounded-full px-2 py-0.5 font-mono text-[11px] font-semibold {{ $runtimeInfo['app_debug'] ? 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                            {{ $runtimeInfo['app_debug'] ? 'Aktif (Pastikan false di produksi)' : 'Nonaktif' }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Koneksi Database</dt>
                    <dd class="font-mono font-semibold {{ $databaseConnected ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                        {{ $runtimeInfo['db_driver'] }} ({{ $databaseConnected ? 'Terhubung' : 'Gagal' }})
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">PHP / Laravel</dt>
                    <dd class="font-mono text-slate-900 dark:text-white">PHP {{ $runtimeInfo['php_version'] }} | Laravel {{ $runtimeInfo['laravel_version'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Zona Waktu &amp; Bahasa</dt>
                    <dd class="font-mono text-slate-900 dark:text-white">{{ $runtimeInfo['timezone'] }} | {{ $runtimeInfo['locale'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-slate-500 dark:text-slate-400">Queue / Broadcast Driver</dt>
                    <dd class="font-mono text-slate-900 dark:text-white">{{ $runtimeInfo['queue_connection'] }} / {{ $runtimeInfo['broadcast_connection'] }}</dd>
                </div>
            </dl>
        </section>

        {{-- 4. Jadwal Tugas Otomatis --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h3 class="font-heading text-base font-bold text-slate-900 dark:text-white">Tugas Terjadwal (Laravel Scheduler)</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Didefinisikan pada <code class="font-mono">routes/console.php</code>. Memerlukan cron/systemd timer aktif di server.</p>

            <div class="mt-4 space-y-3">
                @foreach ($scheduledTasks as $task)
                    <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 text-xs dark:border-[#27273A] dark:bg-[#14121F]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <code class="font-mono font-bold text-[#7138D3] dark:text-purple-300">php artisan {{ $task['command'] }}</code>
                            <span class="rounded-md bg-white px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200 dark:bg-[#1C1C2A] dark:text-slate-200 dark:ring-[#2D2D3F]">
                                {{ $task['schedule'] }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-slate-600 dark:text-slate-300">{{ $task['purpose'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
