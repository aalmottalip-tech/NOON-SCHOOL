<?php

namespace Tests\Feature\Authorization;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SchoolRolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_school_role_grants_its_permissions_without_granting_other_roles_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $teacher->assignRole('Teacher');

        $this->assertTrue(Gate::forUser($teacher)->allows('attendance.students.record'));
        $this->assertFalse(Gate::forUser($teacher)->allows('finance.invoices.manage'));
    }

    public function test_a_school_user_can_receive_an_individual_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $student = User::factory()->create(['role' => 'student']);
        $permission = Permission::query()->where('name', 'finance.reports.view')->where('guard_name', 'web')->firstOrFail();
        $student->syncPermissionDecisions([$permission->id => 'allow']);

        $this->assertTrue(Gate::forUser($student)->allows('finance.reports.view'));
    }

    public function test_rerunning_role_seeder_preserves_custom_role_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customPermission = Permission::create([
            'name' => 'reports.export',
            'guard_name' => 'web',
        ]);
        $teacherRole = Role::query()->where('name', 'Teacher')->firstOrFail();
        $teacherRole->permissions()->syncWithoutDetaching([$customPermission->id => ['type' => 'allow']]);
        $attendancePermission = Permission::query()->where('name', 'attendance.students.record')->where('guard_name', 'web')->firstOrFail();
        $teacherRole->permissions()->detach($attendancePermission);

        $this->seed(RolePermissionSeeder::class);

        $teacher = User::factory()->create(['role' => 'teacher']);
        $teacher->assignRole($teacherRole);
        $this->assertTrue(Gate::forUser($teacher)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($teacher)->allows('attendance.students.record'));

        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $invoiceViewPermission = Permission::query()->where('name', 'finance.invoices.view')->where('guard_name', 'admin')->firstOrFail();
        $adminRole->permissions()->detach($invoiceViewPermission);
        $this->seed(RolePermissionSeeder::class);

        $legacyUser = User::factory()->create(['role' => 'legacy_admin', 'status' => 'inactive']);
        $admin = Admin::create([
            'legacy_user_id' => $legacyUser->id,
            'name' => $legacyUser->name,
            'email' => $legacyUser->email,
            'password' => 'password',
            'status' => 'active',
            'super_admin' => false,
        ]);
        $admin->assignRole($adminRole);
        $this->assertFalse(Gate::forUser($admin)->allows('finance.invoices.view'));
    }

    public function test_teacher_without_exam_view_permission_gets_forbidden_response(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $teacher->assignRole('Teacher');
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $examViewPermission = Permission::query()->where('name', 'exams.view')->where('guard_name', 'web')->firstOrFail();
        $teacher->roles()->firstOrFail()->permissions()->detach($examViewPermission);

        $this->actingAs($teacher)
            ->get(route('dashboard.teacher.exams'))
            ->assertForbidden();
    }

    public function test_a_direct_deny_overrides_role_allow_and_inherit_removes_the_override(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $permission = Permission::query()->where('name', 'exams.view')->where('guard_name', 'web')->firstOrFail();

        $teacher->syncPermissionDecisions([$permission->id => 'deny']);
        $this->assertFalse($teacher->can('exams.view'));

        $teacher->syncPermissionDecisions([$permission->id => 'inherit']);
        $this->assertTrue($teacher->can('exams.view'));
    }

    public function test_a_super_admin_overrides_permissions_in_the_admin_guard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $legacyUser = User::factory()->create(['role' => 'legacy_admin', 'status' => 'inactive']);
        $admin = Admin::create([
            'legacy_user_id' => $legacyUser->id,
            'name' => $legacyUser->name,
            'email' => $legacyUser->email,
            'password' => 'password',
            'status' => 'active',
            'super_admin' => true,
        ]);

        $this->assertTrue($admin->can('security.permissions.manage'));
        $this->assertTrue($admin->can('unregistered.ability'));
    }
}
