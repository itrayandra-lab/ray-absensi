<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_only_offers_sso_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('name="login"', false)
            ->assertDontSee('name="password"', false)
            ->assertSee(route('sso.redirect'), false);
    }

    public function test_password_login_is_no_longer_accepted(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'password' => bcrypt('password')]);

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertStatus(405);
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
