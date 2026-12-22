<?php

namespace App\Models\Concerns;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Str;
use InvalidArgumentException;

trait HasRoles
{
    /**
     * @return MorphToMany<Role, $this>
     */
    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id')
            ->where('roles.guard_name', $this->permissionGuardName());
    }

    /**
     * @return MorphToMany<Permission, $this>
     */
    public function permissions(): MorphToMany
    {
        return $this->morphToMany(Permission::class, 'model', 'model_abilities', 'model_id', 'permission_id')
            ->withPivot('type')
            ->where('permissions.guard_name', $this->permissionGuardName());
    }

    public function hasRole(Role|string $role): bool
    {
        if ($role instanceof Role) {
            return $role->guard_name === $this->permissionGuardName()
                && $this->roles()->whereKey($role->getKey())->exists();
        }

        return $this->roles()
            ->whereRaw('LOWER(roles.name) = ?', [Str::lower($role)])
            ->exists();
    }

    /**
     * @param  array<Role|string>|Role|string  ...$roles
     */
    public function assignRole(array|Role|string ...$roles): static
    {
        $this->roles()->syncWithoutDetaching($this->resolveRoleIds($roles));

        return $this;
    }

    /**
     * @param  array<Role|string>|Role|string  ...$roles
     */
    public function syncRoles(array|Role|string ...$roles): static
    {
        $this->roles()->sync($this->resolveRoleIds($roles));

        return $this;
    }

    public function hasPermissionTo(Permission|string $permission): bool
    {
        $permissionName = $permission instanceof Permission ? $permission->name : $permission;
        $guardName = $this->permissionGuardName();

        if ($permission instanceof Permission && $permission->guard_name !== $guardName) {
            return false;
        }

        $permissionId = Permission::query()
            ->where('name', $permissionName)
            ->where('guard_name', $guardName)
            ->value('id');

        if ($permissionId === null) {
            return false;
        }

        $isDenied = $this->permissions()
            ->where('permissions.id', $permissionId)
            ->wherePivot('type', 'deny')
            ->exists()
            || $this->roles()->whereHas('abilities', static function (Builder $query) use ($permissionId): void {
                $query->where('permission_id', $permissionId)->where('type', 'deny');
            })->exists();

        if ($isDenied) {
            return false;
        }

        return $this->permissions()
            ->where('permissions.id', $permissionId)
            ->wherePivot('type', 'allow')
            ->exists()
            || $this->roles()->whereHas('abilities', static function (Builder $query) use ($permissionId): void {
                $query->where('permission_id', $permissionId)->where('type', 'allow');
            })->exists();
    }

    /**
     * @param  array<int|string, 'allow'|'deny'|'inherit'>  $decisions
     */
    public function syncPermissionDecisions(array $decisions): static
    {
        $permissionIds = Permission::query()
            ->where('guard_name', $this->permissionGuardName())
            ->whereIn('id', array_map('intval', array_keys($decisions)))
            ->pluck('id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->all();

        if (count($permissionIds) !== count($decisions)) {
            throw new InvalidArgumentException('Every permission must match the account guard.');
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

    public function permissionGuardName(): string
    {
        return 'web';
    }

    public function getSchoolActorId(): int
    {
        return (int) $this->getKey();
    }

    public function isSuperAdmin(): bool
    {
        return false;
    }

    /**
     * @param  array<Role|string>  $roles
     * @return list<int>
     */
    private function resolveRoleIds(array $roles): array
    {
        return collect($roles)
            ->flatten()
            ->map(function (Role|string $role): int {
                if ($role instanceof Role) {
                    if ($role->guard_name !== $this->permissionGuardName()) {
                        throw new InvalidArgumentException('The role guard must match the account guard.');
                    }

                    return (int) $role->getKey();
                }

                return (int) Role::query()
                    ->where('guard_name', $this->permissionGuardName())
                    ->whereRaw('LOWER(name) = ?', [Str::lower($role)])
                    ->firstOrFail()
                    ->getKey();
            })
            ->unique()
            ->values()
            ->all();
    }
}
