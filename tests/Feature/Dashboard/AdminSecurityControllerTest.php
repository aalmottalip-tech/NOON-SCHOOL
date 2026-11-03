<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSecurityControllerTest extends TestCase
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

    public function test_admin_can_change_another_account_role_and_status(): void
    {
        $teacher = User::where('email', 'teacher.math@noon.test')->firstOrFail();

        $response = $this->put(route('dashboard.admin.security.users.update', $teacher), [
            'role' => 'student',
            'status' => 'suspended',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'student',
            'status' => 'suspended',
        ]);
        $this->assertTrue($teacher->fresh()->hasRole('Student'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_access_updated',
            'model_id' => $teacher->id,
        ]);
    }

    public function test_admin_cannot_change_own_role_or_disable_own_account(): void
    {
        $admin = auth()->user();

        $response = $this->from(route('dashboard.admin.security.index'))
            ->put(route('dashboard.admin.security.users.update', $admin), [
                'role' => 'teacher',
                'status' => 'inactive',
            ]);

        $response->assertRedirect(route('dashboard.admin.security.index'));
        $response->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'status' => 'active',
        ]);
    }
}
