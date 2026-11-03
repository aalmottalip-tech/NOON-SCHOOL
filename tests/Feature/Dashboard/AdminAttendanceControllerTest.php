<?php

namespace Tests\Feature\Dashboard;

use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceControllerTest extends TestCase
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

    public function test_admin_can_record_attendance_for_an_enrolled_student(): void
    {
        $enrollment = StudentEnrollment::whereHas('user', fn ($query) => $query->where('email', 'student.yousef@noon.test'))
            ->where('status', 'active')
            ->firstOrFail();
        $date = today()->toDateString();

        $response = $this->post(route('dashboard.attendance.students.store'), [
            'academic_section_id' => $enrollment->academic_section_id,
            'date' => $date,
            'attendance' => [
                $enrollment->id => [
                    'status' => 'present',
                    'notes' => 'وصل قبل بداية الدوام.',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('student_attendances', [
            'student_enrollment_id' => $enrollment->id,
            'academic_section_id' => $enrollment->academic_section_id,
            'status' => 'present',
            'recorded_by' => auth()->id(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student_attendance_recorded',
            'model_id' => $enrollment->academic_section_id,
        ]);
        $attendance = StudentAttendance::where('student_enrollment_id', $enrollment->id)->whereDate('date', $date)->firstOrFail();
        $this->assertSame($date, $attendance->date->toDateString());
        $this->assertSame(1, StudentAttendance::where('student_enrollment_id', $enrollment->id)->whereDate('date', $date)->count());
    }
}
