<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\Admin;
use App\Models\StudentEnrollment;
use App\Models\StudentPromotion;
use App\Models\StudentStatusHistory;
use App\Models\StudentTransferRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentLifecycleControllerTest extends TestCase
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

    public function test_approved_promotion_moves_student_to_a_new_active_enrollment(): void
    {
        $enrollment = StudentEnrollment::whereHas('user', fn ($query) => $query->where('email', 'student.yousef@noon.test'))
            ->where('status', 'active')
            ->firstOrFail();
        $nextGrade = AcademicGrade::where('level', 2)->firstOrFail();
        $targetSection = AcademicSection::create([
            'academic_grade_id' => $nextGrade->id,
            'name' => 'الشعبة التمهيدية للترقية',
            'academic_year' => '2027-2028',
            'capacity' => 10,
            'current_enrollment' => 0,
            'is_active' => true,
        ]);

        $this->post(route('dashboard.admin.lifecycle.promotions.store'), [
            'student_enrollment_id' => $enrollment->id,
            'promotion_type' => 'promotion',
            'to_academic_section_id' => $targetSection->id,
            'to_academic_year' => '2027-2028',
            'reason' => 'اجتياز متطلبات العام الدراسي.',
            'effective_date' => today()->toDateString(),
        ])->assertRedirect();

        $promotion = StudentPromotion::where('student_enrollment_id', $enrollment->id)->firstOrFail();
        $this->put(route('dashboard.admin.lifecycle.promotions.review', $promotion), [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_promotions', [
            'id' => $promotion->id,
            'status' => 'approved',
            'approved_by' => auth()->id(),
        ]);
        $this->assertDatabaseHas('student_enrollments', [
            'id' => $enrollment->id,
            'status' => 'graduated',
        ]);
        $this->assertDatabaseHas('student_enrollments', [
            'user_id' => $enrollment->user_id,
            'academic_section_id' => $targetSection->id,
            'academic_year' => '2027-2028',
            'status' => 'active',
        ]);
        $this->assertSame(1, StudentStatusHistory::where('student_enrollment_id', $enrollment->id)->where('status', 'graduated')->count());
        $this->assertDatabaseHas('academic_sections', [
            'id' => $targetSection->id,
            'current_enrollment' => 1,
        ]);
    }

    public function test_guardian_can_request_transfer_for_a_linked_student(): void
    {
        $guardian = User::where('email', 'guardian.omar@noon.test')->firstOrFail();
        $enrollment = StudentEnrollment::whereHas('user', fn ($query) => $query->where('email', 'student.yousef@noon.test'))
            ->where('status', 'active')
            ->firstOrFail();

        $response = $this->actingAs($guardian)
            ->post(route('student.transfer-requests.store'), [
                'student_enrollment_id' => $enrollment->id,
                'direction' => 'out',
                'school_name' => 'مدرسة جديدة',
                'reason' => 'انتقال الأسرة إلى مدينة أخرى.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('student_transfer_requests', [
            'student_enrollment_id' => $enrollment->id,
            'direction' => 'out',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student_transfer_requested',
            'model_type' => StudentTransferRequest::class,
        ]);
    }

    public function test_guardian_cannot_request_transfer_for_an_unlinked_student(): void
    {
        $guardian = User::where('email', 'guardian.hind@noon.test')->firstOrFail();
        $enrollment = StudentEnrollment::whereHas('user', fn ($query) => $query->where('email', 'student.yousef@noon.test'))
            ->where('status', 'active')
            ->firstOrFail();

        $this->actingAs($guardian)
            ->post(route('student.transfer-requests.store'), [
                'student_enrollment_id' => $enrollment->id,
                'direction' => 'out',
                'school_name' => 'مدرسة جديدة',
                'reason' => 'طلب غير مصرح.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('student_transfer_requests', [
            'student_enrollment_id' => $enrollment->id,
            'school_name' => 'مدرسة جديدة',
        ]);
    }
}
