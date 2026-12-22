<?php

namespace Tests\Feature\Dashboard;

use App\Models\Admin;
use App\Models\HrDepartment;
use App\Models\HrEmployee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHrControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_create_department(): void
    {
        $response = $this->post(route('dashboard.admin.hr.departments.store'), [
            'name' => 'شؤون المرافق',
            'code' => 'FACILITIES',
            'description' => 'إدارة مرافق المدرسة.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('hr_departments', [
            'name' => 'شؤون المرافق',
            'code' => 'FACILITIES',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hr_department_created',
            'model_type' => HrDepartment::class,
        ]);
    }

    public function test_admin_can_update_employee_profile(): void
    {
        $employee = HrEmployee::where('employee_number', 'EMP-1001')->firstOrFail();
        $department = HrDepartment::where('code', 'LANG-HUM')->firstOrFail();

        $response = $this->put(route('dashboard.admin.hr.employees.update', $employee), [
            'user_id' => $employee->user_id,
            'employee_number' => 'EMP-1001-UPDATED',
            'first_name' => 'خليل',
            'last_name' => 'إبراهيم',
            'position' => 'رئيس قسم الرياضيات',
            'department_id' => $department->id,
            'hire_date' => '2023-08-15',
            'base_salary' => '8000.00',
            'phone' => '0502223344',
            'address' => 'الرياض',
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('hr_employees', [
            'id' => $employee->id,
            'employee_number' => 'EMP-1001-UPDATED',
            'position' => 'رئيس قسم الرياضيات',
            'department_id' => $department->id,
            'base_salary' => '8000.00',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hr_employee_updated',
            'model_type' => HrEmployee::class,
            'model_id' => $employee->id,
        ]);
    }

    public function test_admin_cannot_link_employee_profile_to_student_account(): void
    {
        $employee = HrEmployee::where('employee_number', 'EMP-1001')->firstOrFail();
        $student = User::where('email', 'student.yousef@noon.test')->firstOrFail();

        $response = $this->put(route('dashboard.admin.hr.employees.update', $employee), [
            'user_id' => $student->id,
            'employee_number' => $employee->employee_number,
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'position' => $employee->position,
            'department_id' => $employee->department_id,
            'hire_date' => $employee->hire_date->toDateString(),
            'base_salary' => $employee->base_salary,
            'status' => $employee->status,
        ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertDatabaseHas('hr_employees', [
            'id' => $employee->id,
            'user_id' => $employee->user_id,
            'employee_number' => $employee->employee_number,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'hr_employee_updated',
            'model_id' => $employee->id,
        ]);
    }

    public function test_teacher_cannot_manage_hr_records(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->actingAs($teacher)
            ->post(route('dashboard.admin.hr.departments.store'), [
                'name' => 'قسم غير مصرح',
            ])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('hr_departments', ['name' => 'قسم غير مصرح']);
    }
}
