<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Admin extends User
{
    protected $table = 'admins';

    protected $fillable = [
        'legacy_user_id',
        'name',
        'email',
        'phone',
        'avatar',
        'email_verified_at',
        'password',
        'status',
        'super_admin',
    ];

    protected function casts(): array
    {
        return parent::casts() + [
            'super_admin' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function legacyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'legacy_user_id');
    }

    /**
     * @return HasOne<HrEmployee, $this>
     */
    public function employeeProfile(): HasOne
    {
        return $this->hasOne(HrEmployee::class, 'user_id', 'legacy_user_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'legacy_user_id');
    }

    /**
     * @return HasMany<NotificationPreference, $this>
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class, 'user_id', 'legacy_user_id');
    }

    public function permissionGuardName(): string
    {
        return 'admin';
    }

    public function getRoleAttribute(): string
    {
        return 'admin';
    }

    public function schoolRole(): ?string
    {
        return 'admin';
    }

    public function getSchoolActorId(): int
    {
        return (int) $this->legacy_user_id;
    }

    public function isAdmin(): bool
    {
        return true;
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->super_admin;
    }
}
