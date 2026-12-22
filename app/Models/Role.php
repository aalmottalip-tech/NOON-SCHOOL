<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphedByMany;
use InvalidArgumentException;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'guard_name',
    ];

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_abilities', 'role_id', 'permission_id')
            ->withPivot('type')
            ->where('permissions.guard_name', $this->guard_name);
    }

    /**
     * @return HasMany<RoleAbility, $this>
     */
    public function abilities(): HasMany
    {
        return $this->hasMany(RoleAbility::class);
    }

    /**
     * @return MorphedByMany<User, $this>
     */
    public function users(): MorphedByMany
    {
        return $this->morphedByMany(User::class, 'model', 'model_has_roles', 'role_id', 'model_id')
            ->where('roles.guard_name', 'web');
    }

    /**
     * @return MorphedByMany<Admin, $this>
     */
    public function admins(): MorphedByMany
    {
        return $this->morphedByMany(Admin::class, 'model', 'model_has_roles', 'role_id', 'model_id')
            ->where('roles.guard_name', 'admin');
    }

    /**
     * @param  array<Permission|string>|Permission|string  ...$permissions
     */
    public function syncPermissions(array|Permission|string ...$permissions): static
    {
        $permissionIds = collect($permissions)
            ->flatten()
            ->map(function (Permission|string $permission): int {
                if ($permission instanceof Permission) {
                    if ($permission->guard_name !== $this->guard_name) {
                        throw new InvalidArgumentException('Role and permission guards must match.');
                    }

                    return (int) $permission->getKey();
                }

                return (int) Permission::query()
                    ->where('guard_name', $this->guard_name)
                    ->where('name', $permission)
                    ->firstOrFail()
                    ->getKey();
            })
            ->unique()
            ->values()
            ->all();

        $this->permissions()->sync(array_fill_keys($permissionIds, ['type' => 'allow']));

        return $this;
    }

    /**
     * @param  array<int|string, 'allow'|'deny'|'inherit'>  $decisions
     */
    public function syncAbilityDecisions(array $decisions): static
    {
        $permissionIds = Permission::query()
            ->where('guard_name', $this->guard_name)
            ->whereIn('id', array_map('intval', array_keys($decisions)))
            ->pluck('id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->all();

        if (count($permissionIds) !== count($decisions)) {
            throw new InvalidArgumentException('Every permission must match the role guard.');
        }

        $sync = [];
        foreach ($decisions as $permissionId => $type) {
            if ($type !== 'inherit') {
                $sync[(int) $permissionId] = ['type' => $type];
            }
        }

        $this->permissions()->sync($sync);

        return $this;
    }
}
