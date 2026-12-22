<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('super_admin')->default(false);
            $table->timestamps();
        });

        Schema::create('admin_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('role_abilities', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->enum('type', ['allow', 'deny']);
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('model_abilities', function (Blueprint $table): void {
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->enum('type', ['allow', 'deny']);
            $table->primary(['permission_id', 'model_id', 'model_type'], 'model_abilities_permission_model_type_primary');
            $table->index(['model_id', 'model_type'], 'model_abilities_model_id_model_type_index');
        });

        DB::transaction(function (): void {
            $adminUsers = DB::table('users')->where('role', 'admin')->get();

            DB::table('roles')->where('name', 'Admin')->where('guard_name', 'web')->update(['guard_name' => 'admin']);

            $roleIds = [];
            foreach (['Admin' => 'admin', 'Teacher' => 'web', 'Student' => 'web', 'Guardian' => 'web'] as $name => $guard) {
                $role = DB::table('roles')->where('name', $name)->where('guard_name', $guard)->first();

                $hasAccounts = $name === 'Admin'
                    ? $adminUsers->isNotEmpty()
                    : DB::table('users')->where('role', Str::lower($name))->exists();

                if (! $role && ! $hasAccounts) {
                    continue;
                }

                $roleIds[$name] = $role?->id ?? DB::table('roles')->insertGetId([
                    'name' => $name,
                    'guard_name' => $guard,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($adminUsers as $admin) {
                DB::table('admins')->insert([
                    'id' => $admin->id,
                    'legacy_user_id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'avatar' => $admin->avatar,
                    'email_verified_at' => $admin->email_verified_at,
                    'password' => $admin->password,
                    'remember_token' => $admin->remember_token,
                    'two_factor_secret' => $admin->two_factor_secret,
                    'two_factor_recovery_codes' => $admin->two_factor_recovery_codes,
                    'two_factor_confirmed_at' => $admin->two_factor_confirmed_at,
                    'status' => $admin->status,
                    'super_admin' => false,
                    'created_at' => $admin->created_at,
                    'updated_at' => $admin->updated_at,
                ]);
            }

            $adminIds = $adminUsers->pluck('id')->all();
            if ($adminIds !== []) {
                DB::table('model_has_roles')
                    ->where('model_type', 'App\\Models\\User')
                    ->whereIn('model_id', $adminIds)
                    ->update(['model_type' => 'App\\Models\\Admin']);

                DB::table('model_has_permissions')
                    ->where('model_type', 'App\\Models\\User')
                    ->whereIn('model_id', $adminIds)
                    ->update(['model_type' => 'App\\Models\\Admin']);

                DB::table('notifications')
                    ->where('notifiable_type', 'App\\Models\\User')
                    ->whereIn('notifiable_id', $adminIds)
                    ->update(['notifiable_type' => 'App\\Models\\Admin']);

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->whereIn('user_id', $adminIds)->update(['user_id' => null]);
                }

                DB::table('password_reset_tokens')->whereIn('email', $adminUsers->pluck('email')->all())->delete();
            }

            foreach (['Teacher', 'Student', 'Guardian'] as $roleName) {
                $roleId = $roleIds[$roleName] ?? null;
                if ($roleId === null) {
                    continue;
                }

                $columnRole = Str::lower($roleName);
                $existing = DB::table('model_has_roles')
                    ->where('role_id', $roleId)
                    ->where('model_type', 'App\\Models\\User')
                    ->pluck('model_id')
                    ->all();

                foreach (DB::table('users')->where('role', $columnRole)->whereNotIn('id', $existing)->pluck('id') as $userId) {
                    DB::table('model_has_roles')->insertOrIgnore([
                        'role_id' => $roleId,
                        'model_type' => 'App\\Models\\User',
                        'model_id' => $userId,
                    ]);
                }
            }

            $adminRoleUsers = $adminIds === [] || ! isset($roleIds['Admin'])
                ? collect()
                : DB::table('model_has_roles')
                    ->where('role_id', $roleIds['Admin'])
                    ->where('model_type', 'App\\Models\\Admin')
                    ->pluck('model_id');

            foreach ($adminIds as $adminId) {
                if (! $adminRoleUsers->contains($adminId)) {
                    DB::table('model_has_roles')->insertOrIgnore([
                        'role_id' => $roleIds['Admin'],
                        'model_type' => 'App\\Models\\Admin',
                        'model_id' => $adminId,
                    ]);
                }
            }

            foreach (DB::table('permissions')->where('guard_name', 'web')->get() as $permission) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $permission->name,
                    'guard_name' => 'admin',
                    'created_at' => $permission->created_at,
                    'updated_at' => $permission->updated_at,
                ]);
            }

            foreach (DB::table('role_has_permissions')->get() as $rolePermission) {
                $role = DB::table('roles')->find($rolePermission->role_id);
                $permission = DB::table('permissions')->find($rolePermission->permission_id);
                $guard = $role->guard_name;
                $permissionId = DB::table('permissions')
                    ->where('name', $permission->name)
                    ->where('guard_name', $guard)
                    ->value('id');

                DB::table('role_abilities')->insertOrIgnore([
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                    'type' => 'allow',
                ]);
            }

            foreach (DB::table('model_has_permissions')->get() as $modelPermission) {
                $permission = DB::table('permissions')->find($modelPermission->permission_id);
                $guard = $modelPermission->model_type === 'App\\Models\\Admin' ? 'admin' : $permission->guard_name;
                $permissionId = DB::table('permissions')
                    ->where('name', $permission->name)
                    ->where('guard_name', $guard)
                    ->value('id');

                DB::table('model_abilities')->insertOrIgnore([
                    'model_type' => $modelPermission->model_type,
                    'model_id' => $modelPermission->model_id,
                    'permission_id' => $permissionId,
                    'type' => 'allow',
                ]);
            }

            if ($adminIds !== []) {
                DB::table('users')->whereIn('id', $adminIds)->update([
                    'role' => 'legacy_admin',
                    'status' => 'inactive',
                    'remember_token' => null,
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                ]);

                foreach ($adminIds as $adminId) {
                    DB::table('users')->where('id', $adminId)->update([
                        'password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Admin account separation and deny decisions are forward-only; restore a database backup to roll back.');
    }
};
