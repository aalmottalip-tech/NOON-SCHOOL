<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\AcademicTimetable;
use App\Models\Admin;
use App\Models\HrEmployee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTimetableControllerTest extends TestCase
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

    public function test_admin_can_publish_a_valid_draft_and_archive_the_previous_timetable(): void
    {
        $grade = AcademicGrade::where('level', 1)->firstOrFail();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $subject = AcademicSubject::where('code', 'MATH-101')->firstOrFail();
        $teacher = HrEmployee::where('employee_number', 'EMP-1001')->firstOrFail();

        $this->post(route('dashboard.admin.timetable.store'), [
            'academic_grade_id' => $grade->id,
            'academic_section_id' => $section->id,
            'name' => 'الخطة البديلة المعتمدة',
            'academic_year' => $section->academic_year,
            'semester' => 'الفصل الأول',
        ])->assertRedirect();

        $timetable = AcademicTimetable::where('name', 'الخطة البديلة المعتمدة')->firstOrFail();
        $this->post(route('dashboard.admin.timetable.slots.store', $timetable), [
            'day_of_week' => 'tuesday',
            'period_number' => 7,
            'start_time' => '12:30',
            'end_time' => '13:15',
            'academic_subject_id' => $subject->id,
            'hr_employee_id' => $teacher->id,
            'room' => 'قاعة 101',
        ])->assertRedirect();

        $this->put(route('dashboard.admin.timetable.activate', $timetable))
            ->assertRedirect();

        $this->assertDatabaseHas('academic_timetables', [
            'id' => $timetable->id,
            'status' => 'active',
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('academic_timetables', [
            'name' => 'الخطة الدراسية الأساسية - الفصل الأول (المعتمدة)',
            'status' => 'archived',
            'is_default' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_timetable_activated',
            'model_id' => $timetable->id,
        ]);
    }

    public function test_teacher_can_submit_a_timetable_change_request_from_their_schedule(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $employee = $teacher->employeeProfile;
        $timetable = AcademicTimetable::whereHas('slots', fn ($query) => $query->where('hr_employee_id', $employee->id))
            ->firstOrFail();
        $this->actingAs($teacher);

        $response = $this->get(route('dashboard.timetable.mine'));

        $response->assertOk()
            ->assertSee('action="'.route('dashboard.teacher.timetable.change-requests.store', $timetable).'"', false)
            ->assertSee('name="_method" value="PUT"', false);

        $this->put(route('dashboard.teacher.timetable.change-requests.store', $timetable), [
            'proposed_change' => 'تعديل تجريبي لوقت الحصة.',
        ])->assertRedirect();

        $this->assertDatabaseHas('timetable_change_requests', [
            'academic_timetable_id' => $timetable->id,
            'hr_employee_id' => $employee->id,
            'proposed_change' => 'تعديل تجريبي لوقت الحصة.',
            'status' => 'pending',
        ]);
    }
}
