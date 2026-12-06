<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catatan kendala sistem (otomatis maupun laporan manual Siswa / Guru BK).
 *
 * Hanya berisi ringkasan teknis/keluhan operasional yang sudah disanitasi;
 * tidak pernah menyimpan isi percakapan konseling, password, atau kredensial.
 */
class SystemAlert extends Model
{
    public const SOURCE_AUTOMATIC = 'automatic';

    public const SOURCE_MANUAL = 'manual';

    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_LOW = 'low';

    public const STATUS_NEW = 'new';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_NO_ACTION = 'no_action';

    protected $table = 'system_alerts';

    protected $primaryKey = 'alert_id';

    protected $fillable = [
        'reference_code',
        'source',
        'category',
        'title',
        'description',
        'severity',
        'status',
        'fingerprint',
        'occurrence_count',
        'first_occurred_at',
        'last_occurred_at',
        'reporter_user_id',
        'affected_role',
        'feature_name',
        'http_method',
        'route_name',
        'exception_class',
        'log_reference',
        'handled_by_user_id',
        'resolution_notes',
        'read_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'occurrence_count' => 'integer',
            'first_occurred_at' => 'datetime',
            'last_occurred_at' => 'datetime',
            'read_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function severities(): array
    {
        return [
            self::SEVERITY_CRITICAL => 'Critical',
            self::SEVERITY_HIGH => 'High',
            self::SEVERITY_MEDIUM => 'Medium',
            self::SEVERITY_LOW => 'Low',
        ];
    }

    /**
     * @return array<string, int>
     */
    public static function severityWeights(): array
    {
        return [
            self::SEVERITY_CRITICAL => 4,
            self::SEVERITY_HIGH => 3,
            self::SEVERITY_MEDIUM => 2,
            self::SEVERITY_LOW => 1,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_NEW => 'Baru',
            self::STATUS_INVESTIGATING => 'Sedang Diperiksa',
            self::STATUS_IN_PROGRESS => 'Sedang Ditangani',
            self::STATUS_RESOLVED => 'Selesai',
            self::STATUS_NO_ACTION => 'Tidak Memerlukan Tindakan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'messaging' => 'Percakapan & Keluhan',
            'attachment' => 'Lampiran & Berkas',
            'activation_code' => 'Kode Aktivasi',
            'roster_class' => 'Data Siswa, Kelas & Roster',
            'account_access' => 'Akses Akun & Sesi',
            'database' => 'Basis Data (PostgreSQL)',
            'realtime' => 'WebSocket / Laravel Reverb',
            'storage' => 'Penyimpanan Berkas',
            'backup' => 'Backup & Pemulihan',
            'scheduler' => 'Tugas Terjadwal',
            'application' => 'Layanan Aplikasi',
            'other' => 'Lainnya',
        ];
    }

    /**
     * Kategori yang tersedia pada formulir laporan kendala manual Siswa & Guru BK.
     *
     * @return array<string, string>
     */
    public static function manualCategories(): array
    {
        return [
            'messaging' => 'Kendala Chat / Keluhan',
            'attachment' => 'Gagal Unggah / Unduh Lampiran',
            'activation_code' => 'Kendala Kode Aktivasi',
            'roster_class' => 'Kendala Data Siswa / Kelas',
            'account_access' => 'Kendala Akses Akun / Halaman',
            'application' => 'Error Tampilan / Fitur Tidak Berfungsi',
            'other' => 'Kendala Lainnya',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id', 'user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id', 'user_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SystemAlertHistory::class, 'alert_id', 'alert_id')
            ->orderByDesc('created_at')
            ->orderByDesc('history_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_NO_ACTION], true);
    }

    public function severityLabel(): string
    {
        return self::severities()[$this->severity] ?? ucfirst($this->severity);
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? $this->category;
    }

    public function sourceLabel(): string
    {
        return $this->source === self::SOURCE_AUTOMATIC ? 'Deteksi Otomatis' : 'Laporan Manual';
    }

    public function roleLabel(): string
    {
        return match ($this->affected_role) {
            User::ROLE_STUDENT => 'Siswa',
            User::ROLE_COUNSELOR => 'Guru BK',
            User::ROLE_SYSTEM_ADMIN => 'Pengelola Sistem',
            default => 'Sistem / Infrastruktur',
        };
    }

    /**
     * Payload ringkas yang aman untuk broadcast Reverb & dropdown topbar.
     *
     * Sengaja tidak menyertakan deskripsi panjang, detail stack trace,
     * email/NIS pengguna, atau konten konseling.
     *
     * @return array<string, mixed>
     */
    public function toBroadcastPayload(): array
    {
        return [
            'id' => $this->alert_id,
            'reference_code' => $this->reference_code,
            'title' => $this->title,
            'severity' => $this->severity,
            'severity_label' => $this->severityLabel(),
            'category' => $this->category,
            'category_label' => $this->categoryLabel(),
            'source' => $this->source,
            'source_label' => $this->sourceLabel(),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'feature_name' => $this->feature_name,
            'affected_role' => $this->roleLabel(),
            'occurrence_count' => (int) $this->occurrence_count,
            'is_read' => $this->isRead(),
            'last_occurred_at' => $this->last_occurred_at?->format('d/m/Y H:i') ?? '-',
            'last_occurred_relative' => $this->last_occurred_at?->diffForHumans() ?? 'Baru saja',
            'detail_url' => route('admin.alerts.show', $this->alert_id),
        ];
    }
}
