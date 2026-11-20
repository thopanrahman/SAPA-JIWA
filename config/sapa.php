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
        'counselor' => 12 * 60,
        'system_admin' => 8 * 60,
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
        'directory' => env('SAPA_BACKUP_DIR', 'backups'),
        'daily_retention_days' => 30,
        'monthly_retention_months' => 3,
    ],

    'retention' => [
        'years_after_graduation' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Password admin data demo (opsional)
    |--------------------------------------------------------------------------
    */
    'demo_admin_password' => env('SAPA_DEMO_ADMIN_PASSWORD'),
];