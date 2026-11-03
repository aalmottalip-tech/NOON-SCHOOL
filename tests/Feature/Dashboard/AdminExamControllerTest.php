<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicExam;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\HrEmployee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExamControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_create_an_exam_for_an_assigned_subject(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'MATH-101')->firstOrFail();
        $teacher = HrEmployee::where('employee_number', 'EMP-1001')->firstOrFail();

        $response = $this->post(route('dashboard.admin.exams.store'), [
            'academic_grade_id' => $grade->id,
            'academic_section_id' => $section->id,
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $teacher->id,
            'title' => 'اختبار تكاملي جديد',
            'exam_type' => 'quiz',
            'max_score' => 20,
            'exam_date' => today()->toDateString(),
            'duration_minutes' => 30,
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('academic_exams', [
            'title' => 'اختبار تكاملي جديد',
            'academic_section_id' => $section->id,
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $teacher->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_exam_created',
            'model_type' => AcademicExam::class,
        ]);
    }
}
