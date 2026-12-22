<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_sees_qr_code_and_manual_secret(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('two-factor.setup'));
        $user->refresh();
        $secret = decrypt($user->two_factor_secret);

        $response->assertOk()
            ->assertSee('<svg', false)
            ->assertSee($secret);
        $this->assertNotNull($user->two_factor_secret);
    }
}
