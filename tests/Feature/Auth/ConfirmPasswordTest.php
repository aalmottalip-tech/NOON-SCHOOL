<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfirmPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_render_the_password_confirmation_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('password.confirm'));

        $response->assertOk()
            ->assertSee('تأكيد كلمة المرور')
            ->assertSee('action="'.route('password.confirm.store').'"', false)
            ->assertSee('name="password"', false);
    }

    public function test_correct_password_confirms_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('password.confirm.store'), [
            'password' => 'password',
        ]);

        $response->assertRedirect(config('fortify.home'))
            ->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_incorrect_password_returns_an_error_without_confirming_the_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), [
                'password' => 'incorrect-password',
            ]);

        $response->assertRedirect(route('password.confirm'))
            ->assertSessionHasErrors('password')
            ->assertSessionMissing('auth.password_confirmed_at');
    }
}
