<?php

namespace Tests\Feature\Dashboard;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSecurityControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now(), 'super_admin' => false])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_change_another_account_role_and_status(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();

        $response = $this->put(route('dashboard.admin.security.users.update', $teacher), [
            'role' => 'student',
            'status' => 'suspended',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'student',
            'status' => 'suspended',
        ]);
        $updatedTeacher = $teacher->fresh();
        $this->assertTrue($updatedTeacher->hasRole('Student'));
        $this->assertFalse($updatedTeacher->hasRole('Teacher'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_access_updated',
            'model_id' => $teacher->id,
        ]);
    }

    public function test_admin_cannot_change_own_role_or_disable_own_account(): void
    {
        $admin = auth('admin')->user();

        $response = $this->from(route('dashboard.admin.security.index'))
            ->put(route('dashboard.admin.security.users.update', $admin->legacy_user_id), [
                'role' => 'teacher',
                'status' => 'inactive',
            ]);

        $response->assertNotFound();
        $this->assertDatabaseHas('users', [
            'id' => $admin->legacy_user_id,
            'role' => 'legacy_admin',
            'status' => 'inactive',
        ]);
    }

    public function test_admin_can_create_a_custom_permission_and_assign_it_to_a_role(): void
    {
        $this->post(route('dashboard.admin.security.permissions.store'), [
            'name' => 'reports.export',
            'guard_name' => 'web',
        ])->assertRedirect();

        $permission = Permission::query()->where('name', 'reports.export')->firstOrFail();
        $teacherRole = Role::query()->where('name', 'Teacher')->firstOrFail();

        $this->put(route('dashboard.admin.security.roles.permissions.update', $teacherRole), [
            'decisions' => [$permission->id => 'allow'],
        ])->assertRedirect();

        $teacher = User::query()->where('email', 'teacher.math@noon.test')->firstOrFail();
        $this->assertTrue($teacher->can('reports.export'));
        $this->assertDatabaseHas('role_abilities', [
            'role_id' => $teacherRole->id,
            'permission_id' => $permission->id,
            'type' => 'allow',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission_created',
            'model_id' => $permission->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role_permissions_updated',
            'model_id' => $teacherRole->id,
        ]);
    }

    public function test_admin_can_view_permission_management_interface(): void
    {
        $this->get(route('dashboard.admin.security.permissions'))
            ->assertOk()
            ->assertSee('إنشاء صلاحية')
            ->assertSee('صلاحيات الأدوار')
            ->assertSee('قرارات صلاحيات حساب محدد');
    }

    public function test_admin_without_security_view_permission_cannot_view_security_dashboard(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $permission = Permission::query()->where('name', 'security.view')->where('guard_name', 'admin')->firstOrFail();
        $adminRole->permissions()->detach($permission);

        $this->get(route('dashboard.admin.security.index'))
            ->assertForbidden();
    }

    public function test_admin_without_user_management_permission_cannot_change_account_access(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $permission = Permission::query()->where('name', 'security.users.manage')->where('guard_name', 'admin')->firstOrFail();
        $adminRole->permissions()->detach($permission);
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();

        $this->put(route('dashboard.admin.security.users.update', $teacher), [
            'role' => 'student',
            'status' => 'suspended',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);
    }

    public function test_admin_without_permission_management_permission_cannot_change_role_permissions(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $permission = Permission::query()->where('name', 'security.permissions.manage')->where('guard_name', 'admin')->firstOrFail();
        $adminRole->permissions()->detach($permission);
        $teacherRole = Role::query()->where('name', 'Teacher')->firstOrFail();
        $examPermission = Permission::query()->where('name', 'exams.view')->where('guard_name', 'web')->firstOrFail();

        $this->put(route('dashboard.admin.security.roles.permissions.update', $teacherRole), [
            'decisions' => [],
        ])->assertForbidden();

        $this->assertDatabaseHas('role_abilities', [
            'role_id' => $teacherRole->id,
            'permission_id' => $examPermission->id,
            'type' => 'allow',
        ]);
    }

    public function test_hr_payroll_data_is_not_rendered_without_payroll_permissions(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $payrollPermissionIds = Permission::query()
            ->whereIn('name', ['hr.payroll.view', 'hr.payroll.manage'])
            ->where('guard_name', 'admin')
            ->pluck('id');
        $adminRole->permissions()->detach($payrollPermissionIds);

        $this->get(route('dashboard.admin.hr.index'))
            ->assertOk()
            ->assertDontSee('مسيرات الرواتب')
            ->assertDontSee('الراتب الأساسي');
    }

    public function test_admin_can_assign_an_additional_permission_directly_to_a_user(): void
    {
        $permission = Permission::create([
            'name' => 'reports.download',
            'guard_name' => 'web',
        ]);
        $teacher = User::query()->where('email', 'teacher.math@noon.test')->firstOrFail();

        $this->put(route('dashboard.admin.security.users.permissions.update', $teacher), [
            'decisions' => [$permission->id => 'allow'],
        ])->assertRedirect();

        $this->assertTrue($teacher->fresh()->can('reports.download'));
        $this->assertDatabaseHas('model_abilities', [
            'permission_id' => $permission->id,
            'model_id' => $teacher->id,
            'model_type' => User::class,
            'type' => 'allow',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_permissions_updated',
            'model_id' => $teacher->id,
        ]);
    }

    public function test_super_admin_can_create_an_isolated_admin_account(): void
    {
        $actor = auth('admin')->user();
        $actor->forceFill(['super_admin' => true])->save();

        $this->post(route('dashboard.admin.security.admins.store'), [
            'name' => 'مدير جديد',
            'email' => 'new.admin@noon.test',
            'phone' => '0501234567',
            'password' => 'new-admin-password-123',
            'password_confirmation' => 'new-admin-password-123',
            'status' => 'active',
        ])->assertRedirect();

        $newAdmin = Admin::query()->where('email', 'new.admin@noon.test')->firstOrFail();
        $this->assertTrue($newAdmin->hasRole('Admin'));
        $this->assertDatabaseHas('users', [
            'id' => $newAdmin->legacy_user_id,
            'role' => 'legacy_admin',
            'status' => 'inactive',
        ]);
        $this->assertFalse(Auth::guard('web')->attempt([
            'email' => 'new.admin@noon.test',
            'password' => 'new-admin-password-123',
        ]));
        $this->assertTrue(Auth::guard('admin')->attempt([
            'email' => 'new.admin@noon.test',
            'password' => 'new-admin-password-123',
        ]));
        $this->assertSame($newAdmin->id, Auth::guard('admin')->id());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin_account_created',
            'model_type' => Admin::class,
            'model_id' => $newAdmin->id,
        ]);
    }

    public function test_super_admin_cannot_disable_the_last_active_super_admin(): void
    {
        $admin = auth('admin')->user();
        $admin->forceFill(['super_admin' => true])->save();

        $this->from(route('dashboard.admin.security.index'))
            ->put(route('dashboard.admin.security.admins.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'status' => 'inactive',
            ])
            ->assertRedirect(route('dashboard.admin.security.index'))
            ->assertSessionHasErrors([
                'super_admin' => 'يجب الإبقاء على مدير أعلى نشط واحد على الأقل.',
            ]);

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'status' => 'active',
            'super_admin' => true,
        ]);
    }

    public function test_super_admin_can_update_an_admin_and_its_legacy_identity(): void
    {
        auth('admin')->user()->forceFill(['super_admin' => true])->save();
        $legacyUser = User::factory()->create([
            'email' => 'previous.admin@noon.test',
            'role' => 'legacy_admin',
            'status' => 'inactive',
        ]);
        $admin = Admin::query()->create([
            'legacy_user_id' => $legacyUser->id,
            'name' => $legacyUser->name,
            'email' => $legacyUser->email,
            'password' => 'previous-admin-password',
            'status' => 'active',
            'super_admin' => false,
        ]);
        $admin->assignRole('Admin');

        $this->put(route('dashboard.admin.security.admins.update', $admin), [
            'name' => 'مدير محدّث',
            'email' => 'updated.admin@noon.test',
            'phone' => '0507654321',
            'status' => 'suspended',
            'password' => 'replacement-admin-password',
            'password_confirmation' => 'replacement-admin-password',
            'super_admin' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'name' => 'مدير محدّث',
            'email' => 'updated.admin@noon.test',
            'phone' => '0507654321',
            'status' => 'suspended',
            'super_admin' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $legacyUser->id,
            'name' => 'مدير محدّث',
            'email' => 'updated.admin@noon.test',
            'phone' => '0507654321',
            'role' => 'legacy_admin',
            'status' => 'inactive',
        ]);
        $this->assertTrue(Hash::check('replacement-admin-password', $admin->fresh()->password));
    }

    public function test_custom_permission_key_requires_a_dotted_action_name(): void
    {
        $response = $this->from(route('dashboard.admin.security.permissions'))
            ->post(route('dashboard.admin.security.permissions.store'), [
                'name' => 'reports',
            ]);

        $response->assertRedirect(route('dashboard.admin.security.permissions'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('permissions', [
            'name' => 'reports',
            'guard_name' => 'web',
        ]);
    }

    public function test_non_admin_cannot_open_permission_management(): void
    {
        $teacher = User::query()->where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($teacher);

        $this->get(route('dashboard.admin.security.permissions'))
            ->assertRedirect(route('login'));
    }
}
