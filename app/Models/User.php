<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun SAPA JIWA (siswa, Guru BK, atau Pengelola Sistem).
 *
 * Primary key mengikuti kamus data ERD (`user_id`), bukan `id`.
 */
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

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
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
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

    public function isCounselor(): bool
    {
        return $this->role === self::ROLE_COUNSELOR;
    }

    public function isSystemAdmin(): bool
    {
        return $this->role === self::ROLE_SYSTEM_ADMIN;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_SYSTEM_ADMIN => 'admin.dashboard',
            self::ROLE_COUNSELOR => 'counselor.dashboard',
            default => 'student.dashboard',
        };
    }
}
