<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicGrade;
use App\Models\Admin;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAcademicControllerTest extends TestCase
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

    public function test_admin_can_create_academic_grade_and_audit_the_change(): void
    {
        $response = $this->post(route('dashboard.admin.academic.grades.store'), [
            'name' => 'الصف الرابع الثانوي',
            'level' => 4,
            'description' => 'صف تجريبي للعام الدراسي القادم.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('academic_grades', [
            'name' => 'الصف الرابع الثانوي',
            'level' => 4,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_grade_created',
            'model_type' => AcademicGrade::class,
        ]);
    }
}
