<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicExam;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\Admin;
use App\Models\HrEmployee;
use App\Models\StudentEnrollment;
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

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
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

    public function test_teacher_can_create_edit_and_delete_their_own_draft_exam(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'MATH-101')->firstOrFail();
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $employee = $teacher->employeeProfile;
        $this->actingAs($teacher);

        $this->get(route('dashboard.teacher.exams'))
            ->assertOk()
            ->assertSee('إنشاء اختبار')
            ->assertSee('action="'.route('dashboard.teacher.exams.store').'"', false)
            ->assertSee('name="hr_employee_id" value="'.$employee->id.'"', false);

        $this->post(route('dashboard.teacher.exams.store'), [
            'academic_grade_id' => $grade->id,
            'academic_section_id' => $section->id,
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $employee->id,
            'title' => 'مسودة اختبار المعلم',
            'exam_type' => 'quiz',
            'max_score' => 20,
            'exam_date' => today()->toDateString(),
            'duration_minutes' => 30,
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
        ])->assertRedirect();

        $exam = AcademicExam::where('title', 'مسودة اختبار المعلم')->firstOrFail();
        $this->assertDatabaseHas('academic_exams', [
            'id' => $exam->id,
            'hr_employee_id' => $employee->id,
            'status' => 'draft',
        ]);

        $this->get(route('dashboard.teacher.exams'))
            ->assertOk()
            ->assertSee('action="'.route('dashboard.teacher.exams.update', $exam).'"', false)
            ->assertSee('action="'.route('dashboard.teacher.exams.destroy', $exam).'"', false);

        $this->put(route('dashboard.teacher.exams.update', $exam), [
            'title' => 'مسودة اختبار المعلم بعد التعديل',
            'exam_type' => 'midterm',
            'max_score' => 40,
            'exam_date' => today()->toDateString(),
            'duration_minutes' => 45,
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
        ])->assertRedirect();

        $this->assertDatabaseHas('academic_exams', [
            'id' => $exam->id,
            'title' => 'مسودة اختبار المعلم بعد التعديل',
            'max_score' => 40,
            'status' => 'draft',
        ]);

        $this->delete(route('dashboard.teacher.exams.destroy', $exam))
            ->assertRedirect();

        $this->assertDatabaseMissing('academic_exams', ['id' => $exam->id]);
    }

    public function test_teacher_cannot_create_an_exam_for_an_unassigned_subject(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'PHYS-101')->firstOrFail();
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($teacher);

        $this->from(route('dashboard.teacher.exams'))
            ->post(route('dashboard.teacher.exams.store'), [
                'academic_grade_id' => $grade->id,
                'academic_section_id' => $section->id,
                'academic_subject_id' => $subject->id,
                'hr_employee_id' => $teacher->employeeProfile->id,
                'title' => 'اختبار مادة غير مسندة',
                'exam_type' => 'quiz',
                'max_score' => 20,
                'exam_date' => today()->toDateString(),
                'duration_minutes' => 30,
                'academic_year' => $section->academic_year,
                'semester' => 'الفصل الأول',
            ])
            ->assertRedirect(route('dashboard.teacher.exams'))
            ->assertSessionHasErrors('academic_section_id');

        $this->assertDatabaseMissing('academic_exams', ['title' => 'اختبار مادة غير مسندة']);
    }

    public function test_teacher_cannot_modify_another_teachers_draft_exam(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'PHYS-101')->firstOrFail();
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $otherTeacher = User::where('email', 'teacher.science@noon.test')->firstOrFail();
        $exam = AcademicExam::create([
            'academic_grade_id' => $grade->id,
            'academic_section_id' => $section->id,
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $otherTeacher->employeeProfile->id,
            'title' => 'مسودة تخص معلمًا آخر',
            'exam_type' => 'quiz',
            'max_score' => 20,
            'exam_date' => today()->toDateString(),
            'duration_minutes' => 30,
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
            'status' => 'draft',
            'created_by' => $otherTeacher->id,
        ]);
        $this->actingAs($teacher);

        $this->put(route('dashboard.teacher.exams.update', $exam), ['title' => 'محاولة تعديل'])
            ->assertForbidden();
        $this->delete(route('dashboard.teacher.exams.destroy', $exam))
            ->assertForbidden();

        $this->assertDatabaseHas('academic_exams', [
            'id' => $exam->id,
            'title' => 'مسودة تخص معلمًا آخر',
        ]);
    }

    public function test_teacher_cannot_modify_or_delete_a_published_exam(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $exam = AcademicExam::where('status', 'published')
            ->where('hr_employee_id', $teacher->employeeProfile->id)
            ->firstOrFail();
        $this->actingAs($teacher);

        $this->put(route('dashboard.teacher.exams.update', $exam), ['title' => 'محاولة تعديل'])
            ->assertNotFound();
        $this->delete(route('dashboard.teacher.exams.destroy', $exam))
            ->assertNotFound();

        $this->assertDatabaseHas('academic_exams', [
            'id' => $exam->id,
            'status' => 'published',
        ]);
    }

    public function test_teacher_cannot_delete_a_draft_exam_with_recorded_results(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'MATH-101')->firstOrFail();
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $exam = AcademicExam::create([
            'academic_grade_id' => $grade->id,
            'academic_section_id' => $section->id,
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $teacher->employeeProfile->id,
            'title' => 'مسودة لها نتائج',
            'exam_type' => 'quiz',
            'max_score' => 20,
            'exam_date' => today()->toDateString(),
            'duration_minutes' => 30,
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
            'status' => 'draft',
            'created_by' => $teacher->id,
        ]);
        $enrollment = StudentEnrollment::whereHas('user', fn ($query) => $query->where('email', 'student.yousef@noon.test'))
            ->firstOrFail();
        $exam->results()->create([
            'student_enrollment_id' => $enrollment->id,
            'score_obtained' => 15,
        ]);
        $this->actingAs($teacher);

        $this->from(route('dashboard.teacher.exams'))
            ->delete(route('dashboard.teacher.exams.destroy', $exam))
            ->assertRedirect(route('dashboard.teacher.exams'))
            ->assertSessionHasErrors('exam');

        $this->assertDatabaseHas('academic_exams', ['id' => $exam->id]);
        $this->assertDatabaseHas('student_exam_results', ['academic_exam_id' => $exam->id]);
    }
}
