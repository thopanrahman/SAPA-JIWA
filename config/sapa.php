<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Versi kebijakan privasi
    |--------------------------------------------------------------------------
    |
    | Naikkan nilai ini ketika kebijakan privasi berubah secara material.
    | Pengguna akan diminta menyetujui ulang versi baru.
    |
    */

    'privacy_policy_version' => env('SAPA_PRIVACY_VERSION', '1.0'),

    /*
    |--------------------------------------------------------------------------
    | Batas umur sesi absolut (menit)
    |--------------------------------------------------------------------------
    |
    | Session idle mengikuti config('session.lifetime') (30 menit).
    | Nilai berikut membatasi total umur sesi sejak login per role.
    |
    */

    'session_absolute_lifetime' => [
        'student' => 12 * 60,
        'teacher' => 12 * 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Kebijakan password
    |--------------------------------------------------------------------------
    |
    | Panjang minimum 15 karakter tanpa mewajibkan komposisi tertentu.
    | Batas 72 byte mengikuti batas bcrypt; input di atas itu ditolak, bukan
    | dipotong diam-diam.
    |
    */

    'password' => [
        'min_length' => 15,
        'max_bytes' => 72,
    ],

    /*
    |--------------------------------------------------------------------------
    | Kode aktivasi kelas
    |--------------------------------------------------------------------------
    |
    | Kode berlaku tujuh hari dan kuotanya dibatasi jumlah siswa kelas yang
    | belum memiliki akun saat kode dibuat.
    |
    */

    'activation_code' => [
        'ttl_days' => 7,
        'length' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | Keluhan: perasaan dan kategori
    |--------------------------------------------------------------------------
    |
    | Warna kategori mengikuti PRD. Simpan sebagai hex agar dapat dipakai
    | langsung pada style inline (Tailwind tidak mendukung kelas dinamis).
    |
    */

    'feelings' => [
        'senang' => ['label' => 'Senang', 'emoji' => '😊'],
        'sedih' => ['label' => 'Sedih', 'emoji' => '😢'],
        'marah' => ['label' => 'Marah', 'emoji' => '😡'],
        'cemas' => ['label' => 'Cemas', 'emoji' => '😰'],
        'kecewa' => ['label' => 'Kecewa', 'emoji' => '😔'],
        'bingung' => ['label' => 'Bingung', 'emoji' => '😶'],
        'lelah' => ['label' => 'Lelah', 'emoji' => '😴'],
    ],

    'complaint_categories' => [
        'akademik' => ['label' => 'Akademik', 'color' => '#3B82F6'],
        'pertemanan' => ['label' => 'Pertemanan', 'color' => '#EC4899'],
        'keluarga' => ['label' => 'Keluarga', 'color' => '#EAB308'],
        'lingkungan' => ['label' => 'Lingkungan', 'color' => '#22C55E'],
        'pribadi' => ['label' => 'Pribadi', 'color' => '#A855F7'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limit login progresif
    |--------------------------------------------------------------------------
    |
    | Setelah `failures_per_stage` kegagalan, akun+IP dikunci selama durasi
    | pada `lock_minutes`, lalu naik ke tahap berikutnya.
    |
    */

    'login_throttle' => [
        'max_attempts_per_minute' => 5,
        'failures_per_stage' => 5,
        'lock_minutes' => [15, 30, 60],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup dan retensi
    |--------------------------------------------------------------------------
    */

    'backup' => [
        'pg_dump' => env('PG_DUMP_PATH', 'pg_dump'),
        'pg_restore' => env('PG_RESTORE_PATH', 'pg_restore'),
        // Path absolut di luar direktori aplikasi (mis. /var/backups/sapa-jiwa).
        // Jika kosong, fallback ke storage/app/<directory>.
        'path' => env('SAPA_BACKUP_PATH'),
        'directory' => env('SAPA_BACKUP_DIR', 'backups'),
        'daily_retention_days' => (int) env('SAPA_BACKUP_DAILY_RETENTION_DAYS', 30),
        'monthly_retention_months' => (int) env('SAPA_BACKUP_MONTHLY_RETENTION_MONTHS', 3),
        // Kunci enkripsi AES-256-GCM berformat base64:<32 byte> khusus dari environment.
        'encryption_key' => env('SAPA_BACKUP_ENCRYPTION_KEY'),
        'require_encryption' => (bool) env('SAPA_BACKUP_REQUIRE_ENCRYPTION', false),
        // Eksekusi restore langsung dari Web UI dinonaktifkan default demi keamanan
        // sampai SOP pemeliharaan & persetujuan server sekolah siap.
        'allow_web_restore' => (bool) env('SAPA_BACKUP_ALLOW_WEB_RESTORE', false),
        // Penyimpanan off-site: none | local_mount | s3
        'offsite_driver' => env('SAPA_BACKUP_OFFSITE_DRIVER', 'none'),
        'offsite_path' => env('SAPA_BACKUP_OFFSITE_PATH'),
        'offsite_disk' => env('SAPA_BACKUP_OFFSITE_DISK', 's3'),
        'offsite_prefix' => env('SAPA_BACKUP_OFFSITE_PREFIX', 'sapa-jiwa-backups'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Audit Log
    |--------------------------------------------------------------------------
    */

    'audit' => [
        'mask_ip' => (bool) env('SAPA_AUDIT_MASK_IP', false),
        'retention_days' => (int) env('SAPA_AUDIT_RETENTION_DAYS', 365),
    ],

    'retention' => [
        'years_after_graduation' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sistem Notifikasi Kendala (System Alerts)
    |--------------------------------------------------------------------------
    */

    'alerts' => [
        'dedup_window_minutes' => (int) env('SAPA_ALERT_DEDUP_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pemindaian Malware Lampiran (ClamAV / clamd)
    |--------------------------------------------------------------------------
    |
    | Menggunakan protokol INSTREAM / zINSTREAM secara streaming melalui Unix
    | domain socket atau TCP loopback/internal. Kebijakan selalu fail-closed:
    | kegagalan koneksi, timeout, error, atau respons tidak valid menolak
    | unggahan secara sementara. Pada APP_ENV=production, bypass non-aktif
    | tidak pernah diizinkan.
    |
    */

    'clamav' => [
        'enabled' => filter_var(
            env('CLAMAV_ENABLED', env('SAPA_CLAMAV_ENABLED', false)),
            FILTER_VALIDATE_BOOLEAN,
        ),
        // Hanya berlaku di luar production (local/testing) secara eksplisit.
        // Pada APP_ENV=production nilai ini selalu diabaikan (fail-closed mutlak).
        'allow_bypass_in_non_production' => filter_var(
            env('CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION', env('SAPA_CLAMAV_ALLOW_BYPASS', false)),
            FILTER_VALIDATE_BOOLEAN,
        ),
        'command' => env('CLAMAV_COMMAND', 'zINSTREAM'),
        'socket' => env('CLAMAV_SOCKET', env('SAPA_CLAMAV_SOCKET')),
        'host' => env('CLAMAV_HOST', env('SAPA_CLAMAV_HOST', '127.0.0.1')),
        'port' => (int) env('CLAMAV_PORT', env('SAPA_CLAMAV_PORT', 3310)),
        'connect_timeout' => (int) env('CLAMAV_CONNECT_TIMEOUT', env('CLAMAV_TIMEOUT', env('SAPA_CLAMAV_TIMEOUT', 5))),
        'timeout' => (int) env('CLAMAV_TIMEOUT', env('SAPA_CLAMAV_TIMEOUT', 15)),
        'chunk_size' => (int) env('CLAMAV_CHUNK_SIZE', 65536),
        'max_stream_bytes' => (int) env('CLAMAV_MAX_STREAM_BYTES', 15 * 1024 * 1024),
        // Tindakan terhadap berkas terinfeksi: 'quarantine' (isolasi di private storage) atau 'delete'.
        'infected_action' => env('CLAMAV_INFECTED_ACTION', 'quarantine'),
        // Direktori terpisah di dalam disk `local` (storage/app/private) dan di luar `attachments/`
        // agar tidak pernah terakses publik maupun ikut ter-backup dalam arsip lampiran bersih.
        'staging_directory' => 'attachments-staging',
        'quarantine_directory' => 'attachments-quarantine',
    ],

    /*
    |--------------------------------------------------------------------------
    | Mode Pemindai Keamanan Unggahan & Penyimpanan Eksternal (S3 / Privat)
    |--------------------------------------------------------------------------
    |
    | Default `malware_scanner_mode` adalah `clamav` (fail-closed bila clamd mati).
    | Mode `content_validation` hanya dipakai secara eksplisit pada lingkungan
    | evaluasi hemat memori (mis. Railway Free 0,5 GB RAM) sambil tetap
    | menegakkan validasi ekstensi, MIME finfo, magic-byte, blokir executable/script,
    | dan pemeriksaan integritas gambar.
    |
    */
    'malware_scanner_mode' => env('SAPA_MALWARE_SCANNER_MODE', 'clamav'),

    'storage' => [
        'attachments_disk' => env('SAPA_ATTACHMENTS_DISK', 'local'),
        'avatars_disk' => env('SAPA_AVATARS_DISK', env('SAPA_ATTACHMENTS_DISK', 'local')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Password admin data demo (opsional)
    |--------------------------------------------------------------------------
    */
    'demo_admin_password' => env('SAPA_DEMO_ADMIN_PASSWORD'),
];
