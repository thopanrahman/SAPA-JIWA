<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Akun SAPA JIWA.
 *
 * V2 hanya memiliki dua role publik: `student` dan `teacher`. Keduanya
 * memakai pengalaman yang sama; role adalah identitas, bukan hak istimewa.
 *
 * Primary key mengikuti kamus data ERD (`user_id`), bukan `id`.
 */
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

    public const ROLE_TEACHER = 'teacher';

    /**
     * Konstanta lama dipertahankan agar kode/ERD historis tetap dapat dibaca.
     * Role ini tidak lagi dapat dibuat dan seluruh helper-nya selalu false.
     */
    public const ROLE_COUNSELOR = 'counselor';

    public const ROLE_SYSTEM_ADMIN = 'system_admin';

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'email_verified_at',
        'must_change_password',
        'last_seen_at',
        'onboarding_completed_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Email selalu disimpan dalam huruf kecil agar unik tanpa memandang kapitalisasi.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower(trim($value)),
        );
    }

    public function roster(): HasOne
    {
        return $this->hasOne(StudentRoster::class, 'user_id', 'user_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'student_user_id', 'user_id');
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class, 'student_user_id', 'user_id');
    }

    public function counselorAssignments(): HasMany
    {
        return $this->hasMany(ConversationAssignment::class, 'teacher_user_id', 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_user_id', 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'user_id');
    }

    public function privacyConsents(): HasMany
    {
        return $this->hasMany(PrivacyConsent::class, 'user_id', 'user_id');
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isTeacher(): bool
    {
        return $this->role === self::ROLE_TEACHER;
    }

    /**
     * Role V1 tidak lagi memiliki hak apa pun di V2.
     */
    public function isCounselor(): bool
    {
        return false;
    }

    /**
     * Role V1 tidak lagi memiliki hak apa pun di V2.
     */
    public function isSystemAdmin(): bool
    {
        return false;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_TEACHER => 'Guru',
            default => 'Siswa',
        };
    }

    public function dashboardRouteName(): string
    {
        return 'dashboard';
    }

    public function hasCustomAvatar(): bool
    {
        return is_string($this->avatar_storage_key) && trim($this->avatar_storage_key) !== '';
    }

    public function defaultAvatarUrl(): string
    {
        return asset('assets/pages/profile/siswa/fiks/avatar siswa.webp');
    }

    public function avatarUrl(): string
    {
        if (! $this->hasCustomAvatar()) {
            return $this->defaultAvatarUrl();
        }

        $version = substr(sha1((string) $this->avatar_storage_key), 0, 10);

        return route('profile.photo.show', ['v' => $version]);
    }
}
