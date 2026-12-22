<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphedByMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'guard_name',
    ];

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_abilities', 'permission_id', 'role_id')
            ->withPivot('type')
            ->where('roles.guard_name', $this->guard_name);
    }

    /**
     * @return MorphedByMany<User, $this>
     */
    public function users(): MorphedByMany
    {
        return $this->morphedByMany(User::class, 'model', 'model_abilities', 'permission_id', 'model_id')
            ->withPivot('type')
            ->where('permissions.guard_name', 'web');
    }

    /**
     * @return MorphedByMany<Admin, $this>
     */
    public function admins(): MorphedByMany
    {
        return $this->morphedByMany(Admin::class, 'model', 'model_abilities', 'permission_id', 'model_id')
            ->withPivot('type')
            ->where('permissions.guard_name', 'admin');
    }
}
