<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardModulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_render_management_module_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);

        foreach ([
            'dashboard.admin',
            'dashboard.admin.students.index',
            'dashboard.admin.academic.index',
            'dashboard.admin.finance.index',
            'dashboard.admin.hr.index',
            'dashboard.admin.attendance.index',
            'dashboard.admin.timetable.index',
            'dashboard.admin.exams.index',
            'dashboard.admin.lifecycle.index',
            'dashboard.admin.announcements.index',
            'dashboard.admin.security.index',
            'dashboard.admin.security.permissions',
            'dashboard.documents.index',
        ] as $routeName) {
            $this->assertSame(200, $this->get(route($routeName))->status(), "Failed to render {$routeName}");
        }
    }

    public function test_teacher_can_render_teaching_module_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();
        $teacher->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($teacher);

        foreach ([
            'dashboard.teacher',
            'dashboard.teacher.attendance',
            'dashboard.teacher.exams',
            'dashboard.timetable.mine',
            'announcements.mine',
            'notifications.preferences',
            'dashboard.documents.index',
        ] as $routeName) {
            $this->assertSame(200, $this->get(route($routeName))->status(), "Failed to render {$routeName}");
        }
    }

    public function test_student_can_render_student_service_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = User::where('email', 'student.yousef@noon.test')->firstOrFail();
        $student->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($student);

        foreach ([
            'dashboard.student',
            'dashboard.timetable.mine',
            'dashboard.exams.mine',
            'dashboard.attendance.mine',
            'announcements.mine',
            'notifications.preferences',
            'dashboard.documents.index',
        ] as $routeName) {
            $this->assertSame(200, $this->get(route($routeName))->status(), "Failed to render {$routeName}");
        }
    }

    public function test_guardian_can_render_guardian_service_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $guardian = User::where('email', 'guardian.omar@noon.test')->firstOrFail();
        $guardian->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($guardian);

        foreach ([
            'dashboard.guardian',
            'dashboard.timetable.mine',
            'dashboard.exams.mine',
            'dashboard.attendance.mine',
            'announcements.mine',
            'notifications.preferences',
            'dashboard.documents.index',
        ] as $routeName) {
            $this->assertSame(200, $this->get(route($routeName))->status(), "Failed to render {$routeName}");
        }
    }

    public function test_guardian_dashboard_quick_links_have_matching_sections(): void
    {
        $this->seed(DatabaseSeeder::class);
        $guardian = User::where('email', 'guardian.omar@noon.test')->firstOrFail();
        $guardian->forceFill(['two_factor_confirmed_at' => now()])->save();

        $response = $this->actingAs($guardian)->get(route('dashboard.guardian'));

        $response->assertOk()
            ->assertSee('href="#children"', false)
            ->assertSee('id="children"', false)
            ->assertSee('href="#fees"', false)
            ->assertSee('id="fees"', false);
    }
}
