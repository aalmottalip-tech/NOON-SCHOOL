<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\Role;
use App\Models\SchoolUser;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleSpecificLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_no_role_selector_and_posts_to_the_general_login_route(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertDontSee('اختر نوع الحساب')
            ->assertDontSee('role-tab')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="remember" value="1"', false);
    }

    public function test_general_login_redirects_to_the_dashboard_for_the_authenticated_account_role(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $teacher->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard.teacher'));
        $this->assertAuthenticatedAs(SchoolUser::query()->findOrFail($teacher->id), 'web');
    }

    public function test_role_specific_login_accepts_a_checked_remember_me_field(): void
    {
        $guardian = User::factory()->create([
            'role' => 'guardian',
            'status' => 'active',
        ]);

        $response = $this->post(route('login.role.store', ['role' => 'guardian']), [
            'email' => $guardian->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard.guardian'));
        $this->assertAuthenticatedAs(SchoolUser::query()->findOrFail($guardian->id), 'web');
        $this->assertNotNull($guardian->fresh()->remember_token);
    }

    #[DataProvider('roleDashboardRoutes')]
    public function test_role_specific_login_redirects_each_active_role_to_its_dashboard(
        string $role,
        string $dashboardRoute
    ): void {
        $user = User::factory()->create([
            'role' => $role,
            'status' => 'active',
        ]);

        $response = $this->post(route('login.role.store', ['role' => $role]), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route($dashboardRoute));
        $this->assertAuthenticatedAs(SchoolUser::query()->findOrFail($user->id), 'web');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function roleDashboardRoutes(): array
    {
        return [
            'teacher' => ['teacher', 'dashboard.teacher'],
            'student' => ['student', 'dashboard.student'],
            'guardian' => ['guardian', 'dashboard.guardian'],
        ];
    }

    public function test_role_specific_login_rejects_a_user_with_a_different_role(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();

        $response = $this->from(route('login.role', ['role' => 'teacher']))
            ->post(route('login.role.store', ['role' => 'teacher']), [
                'email' => $admin->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('login.role', ['role' => 'teacher']))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_specific_login_preserves_the_role_during_two_factor_authentication(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'status' => 'active',
            'two_factor_secret' => encrypt('two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->post(route('login.role.store', ['role' => 'teacher']), [
            'email' => $teacher->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.expected_role', 'teacher');

        $this->get(route('two-factor.login'))
            ->assertOk();
    }

    public function test_two_factor_challenge_rejects_an_account_whose_role_changed(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'status' => 'active',
            'two_factor_secret' => encrypt('two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->post(route('login.role.store', ['role' => 'teacher']), [
            'email' => $teacher->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.login'));

        $teacher->update(['role' => 'student']);
        $studentRole = Role::firstOrCreate([
            'name' => 'Student',
            'guard_name' => 'web',
        ]);
        $teacher->syncRoles($studentRole);

        $response = $this->post(route('two-factor.login.store'), ['code' => '000000']);

        $response->assertRedirect(route('login.role', ['role' => 'teacher']))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_specific_login_route_rejects_unknown_roles(): void
    {
        $this->get('/login/manager')->assertNotFound();
    }

    public function test_general_login_selects_the_separate_admin_guard_from_the_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard.admin'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_admin_login_uses_the_admin_guard_for_two_factor_challenge(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::query()->where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.guard', 'admin');

        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::query()->where('email', 'admin@noon.test')->firstOrFail();
        $admin->update(['status' => 'inactive']);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }
}
