<?php

namespace Tests\Feature\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeparateAdminAccountsMigrationTest extends TestCase
{
    public function test_migration_separates_admin_credentials_and_preserves_legacy_references(): void
    {
        $connectionName = 'admin_migration_test';
        $previousConnection = DB::getDefaultConnection();

        config()->set("database.connections.{$connectionName}", [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge($connectionName);
        DB::setDefaultConnection($connectionName);

        try {
            $this->createLegacySchema($connectionName);
            $this->insertLegacyRecords();

            $migration = require database_path('migrations/2026_12_03_060036_separate_admin_accounts_and_permission_decisions.php');
            $migration->up();

            $adminPermissionId = DB::table('permissions')
                ->where('name', 'documents.view')
                ->where('guard_name', 'admin')
                ->value('id');

            $this->assertDatabaseHas('admins', [
                'id' => 1,
                'legacy_user_id' => 1,
                'email' => 'admin@noon.test',
                'password' => 'admin-password-hash',
                'status' => 'active',
                'super_admin' => false,
            ]);
            $this->assertDatabaseHas('users', [
                'id' => 1,
                'role' => 'legacy_admin',
                'status' => 'inactive',
            ]);
            $this->assertFalse(Hash::check('admin-password', DB::table('users')->where('id', 1)->value('password')));
            $this->assertDatabaseHas('roles', [
                'id' => 1,
                'name' => 'Admin',
                'guard_name' => 'admin',
            ]);
            $this->assertDatabaseHas('model_has_roles', [
                'role_id' => 1,
                'model_type' => 'App\\Models\\Admin',
                'model_id' => 1,
            ]);
            $this->assertDatabaseHas('role_abilities', [
                'role_id' => 1,
                'permission_id' => $adminPermissionId,
                'type' => 'allow',
            ]);
            $this->assertDatabaseHas('model_abilities', [
                'model_type' => 'App\\Models\\Admin',
                'model_id' => 1,
                'permission_id' => $adminPermissionId,
                'type' => 'allow',
            ]);
            $this->assertDatabaseHas('model_has_roles', [
                'role_id' => 2,
                'model_type' => 'App\\Models\\User',
                'model_id' => 2,
            ]);
            $this->assertDatabaseHas('notifications', [
                'notifiable_type' => 'App\\Models\\Admin',
                'notifiable_id' => 1,
            ]);
            $this->assertDatabaseHas('sessions', [
                'id' => 'admin-session',
                'user_id' => null,
            ]);
            $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'admin@noon.test']);
        } finally {
            DB::setDefaultConnection($previousConnection);
            DB::purge($connectionName);
        }
    }

    private function createLegacySchema(string $connectionName): void
    {
        $schema = Schema::connection($connectionName);
        $schema->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->string('status');
            $table->string('role');
            $table->timestamps();
        });
        $schema->create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        $schema->create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        $schema->create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
        $schema->create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
        $schema->create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
        $schema->create('notifications', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
        });
        $schema->create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
        });
        $schema->create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    private function insertLegacyRecords(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Legacy Admin',
                'email' => 'admin@noon.test',
                'password' => 'admin-password-hash',
                'role' => 'admin',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Teacher',
                'email' => 'teacher@noon.test',
                'password' => 'teacher-password-hash',
                'role' => 'teacher',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Admin', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Teacher', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'documents.view', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('model_has_roles')->insert([
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
            ['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 2],
        ]);
        DB::table('model_has_permissions')->insert([
            ['permission_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
        ]);
        DB::table('role_has_permissions')->insert([
            ['permission_id' => 1, 'role_id' => 1],
            ['permission_id' => 1, 'role_id' => 2],
        ]);
        DB::table('notifications')->insert([
            'id' => 'notice-1',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
        ]);
        DB::table('sessions')->insert(['id' => 'admin-session', 'user_id' => 1]);
        DB::table('password_reset_tokens')->insert([
            'email' => 'admin@noon.test',
            'token' => 'reset-token',
            'created_at' => now(),
        ]);
    }
}
