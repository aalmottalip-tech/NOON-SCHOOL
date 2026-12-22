<?php

namespace Tests\Feature;

use App\Models\AcademicSection;
use App\Models\Admin;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentManagementTest extends TestCase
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

    public function test_admin_can_view_student_list_and_registration_form(): void
    {
        $this->get(route('dashboard.admin.students.index'))
            ->assertOk()
            ->assertSee('يوسف عبدالله الشمري');

        $this->get(route('dashboard.admin.students.create'))
            ->assertOk()
            ->assertSee('تسجيل طالب جديد');
    }

    public function test_admin_can_register_a_student_with_an_enrollment_and_guardian(): void
    {
        $section = AcademicSection::where('name', 'الشعبة (ب)')->firstOrFail();
        $guardian = User::where('email', 'guardian.omar@noon.test')->firstOrFail();

        $response = $this->post(route('dashboard.admin.students.store'), [
            'name' => 'طالب جديد',
            'email' => 'new.student@noon.test',
            'phone' => '0501234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'section_id' => $section->id,
            'enrollment_date' => '2026-11-03',
            'guardian_ids' => [$guardian->id],
        ]);

        $student = User::where('email', 'new.student@noon.test')->firstOrFail();

        $response->assertRedirect(route('dashboard.admin.students.index'));
        $this->assertSame('student', $student->role);
        $this->assertTrue(Hash::check('password123', $student->password));
        $this->assertTrue($student->hasRole('Student'));
        $this->assertTrue($student->guardians()->whereKey($guardian->id)->exists());
        $this->assertDatabaseHas('student_enrollments', [
            'user_id' => $student->id,
            'academic_section_id' => $section->id,
            'academic_year' => $section->academic_year,
            'status' => 'active',
        ]);
        $this->assertSame(1, $section->fresh()->current_enrollment);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student_enrolled',
            'model_type' => StudentEnrollment::class,
        ]);
    }

    public function test_student_registration_is_rejected_when_the_section_is_full(): void
    {
        $section = AcademicSection::where('name', 'الشعبة (أ)')->firstOrFail();
        $section->update([
            'capacity' => $section->enrollments()->where('status', 'active')->count(),
        ]);

        $response = $this->from(route('dashboard.admin.students.create'))
            ->post(route('dashboard.admin.students.store'), [
                'name' => 'طالب خارج السعة',
                'email' => 'capacity.student@noon.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'section_id' => $section->id,
                'enrollment_date' => '2026-11-03',
            ]);

        $response->assertRedirect(route('dashboard.admin.students.create'));
        $response->assertSessionHasErrors('section_id');
        $this->assertDatabaseMissing('users', ['email' => 'capacity.student@noon.test']);
    }

    public function test_admin_can_update_student_details_and_current_section(): void
    {
        $student = User::where('email', 'student.khalid@noon.test')->firstOrFail();
        $previousSection = $student->activeEnrollment->section;
        $section = AcademicSection::where('name', 'الشعبة (ب)')->firstOrFail();

        $this->get(route('dashboard.admin.students.edit', $student))
            ->assertOk()
            ->assertSee('تعديل بيانات الطالب');

        $response = $this->put(route('dashboard.admin.students.update', $student), [
            'name' => 'خالد سليمان النجار',
            'email' => $student->email,
            'phone' => '0557654321',
            'password' => '',
            'password_confirmation' => '',
            'section_id' => $section->id,
            'enrollment_date' => '2026-08-25',
            'guardian_ids' => [],
        ]);

        $response->assertRedirect(route('dashboard.admin.students.index'));
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'phone' => '0557654321',
        ]);
        $this->assertDatabaseHas('student_enrollments', [
            'user_id' => $student->id,
            'academic_section_id' => $section->id,
            'status' => 'active',
        ]);
        $this->assertSame(1, $section->fresh()->current_enrollment);
        $this->assertSame(0, $previousSection->fresh()->current_enrollment);
        $this->assertDatabaseMissing('guardian_student', ['student_id' => $student->id]);
    }

    public function test_non_admin_cannot_access_student_management(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($teacher);

        $this->get(route('dashboard.admin.students.index'))->assertRedirect(route('login'));
    }
}
