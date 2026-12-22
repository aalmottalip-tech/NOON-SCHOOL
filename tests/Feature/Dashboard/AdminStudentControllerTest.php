<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicSection;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentControllerTest extends TestCase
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

    public function test_student_registration_form_includes_new_guardian_account_fields(): void
    {
        $this->get(route('dashboard.admin.students.create'))
            ->assertOk()
            ->assertSee('new_guardian[name]')
            ->assertSee('new_guardian[email]')
            ->assertSee('new_guardian[password]');
    }

    public function test_admin_can_create_and_link_a_guardian_while_enrolling_a_student(): void
    {
        $section = AcademicSection::where('name', 'الشعبة (ب)')->firstOrFail();
        $existingGuardian = User::where('email', 'guardian.hind@noon.test')->firstOrFail();

        $response = $this->post(route('dashboard.admin.students.store'), [
            'name' => 'سارة طالبة جديدة',
            'email' => 'new.student@noon.test',
            'password' => 'StudentPass123',
            'password_confirmation' => 'StudentPass123',
            'section_id' => $section->id,
            'enrollment_date' => today()->toDateString(),
            'guardian_ids' => [$existingGuardian->id],
            'new_guardian' => [
                'name' => 'ولي أمر سارة',
                'email' => 'new.guardian@noon.test',
                'phone' => '0501234567',
                'password' => 'GuardianPass123',
                'password_confirmation' => 'GuardianPass123',
            ],
        ]);

        $response->assertRedirect(route('dashboard.admin.students.index'));

        $student = User::where('email', 'new.student@noon.test')->firstOrFail();
        $guardian = User::where('email', 'new.guardian@noon.test')->firstOrFail();

        $this->assertSame('guardian', $guardian->role);
        $this->assertSame('active', $guardian->status);
        $this->assertTrue($guardian->hasRole('Guardian'));
        $this->assertTrue(Hash::check('GuardianPass123', $guardian->password));
        $this->assertDatabaseHas('guardian_student', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
        ]);
        $this->assertDatabaseHas('guardian_student', [
            'student_id' => $student->id,
            'guardian_id' => $existingGuardian->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'guardian_created',
            'model_type' => User::class,
            'model_id' => $guardian->id,
        ]);
    }

    public function test_student_enrollment_requires_complete_new_guardian_account_details(): void
    {
        $section = AcademicSection::where('name', 'الشعبة (ب)')->firstOrFail();

        $response = $this->from(route('dashboard.admin.students.create'))
            ->post(route('dashboard.admin.students.store'), [
                'name' => 'سارة طالبة جديدة',
                'email' => 'new.student@noon.test',
                'password' => 'StudentPass123',
                'password_confirmation' => 'StudentPass123',
                'section_id' => $section->id,
                'enrollment_date' => today()->toDateString(),
                'new_guardian' => [
                    'name' => 'ولي أمر سارة',
                ],
            ]);

        $response->assertRedirect(route('dashboard.admin.students.create'));
        $response->assertSessionHasErrors([
            'new_guardian.email',
            'new_guardian.password',
            'new_guardian.password_confirmation',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'new.student@noon.test']);
        $this->assertDatabaseMissing('users', ['email' => 'new.guardian@noon.test']);
    }

    public function test_student_enrollment_rejects_an_email_already_used_by_another_account(): void
    {
        $section = AcademicSection::where('name', 'الشعبة (ب)')->firstOrFail();

        $response = $this->from(route('dashboard.admin.students.create'))
            ->post(route('dashboard.admin.students.store'), [
                'name' => 'سارة طالبة جديدة',
                'email' => 'new.student@noon.test',
                'password' => 'StudentPass123',
                'password_confirmation' => 'StudentPass123',
                'section_id' => $section->id,
                'enrollment_date' => today()->toDateString(),
                'new_guardian' => [
                    'name' => 'ولي أمر سارة',
                    'email' => 'guardian.hind@noon.test',
                    'password' => 'GuardianPass123',
                    'password_confirmation' => 'GuardianPass123',
                ],
            ]);

        $response->assertRedirect(route('dashboard.admin.students.create'));
        $response->assertSessionHasErrors('new_guardian.email');
        $this->assertDatabaseMissing('users', ['email' => 'new.student@noon.test']);
    }
}
