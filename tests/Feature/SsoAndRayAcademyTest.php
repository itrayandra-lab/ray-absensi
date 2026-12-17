<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SsoAndRayAcademyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.ssoraycorp.issuer' => 'https://sso.test',
            'services.ssoraycorp.client_id' => 'client-test',
            'services.ssoraycorp.client_secret' => '',
            'services.ssoraycorp.redirect_uri' => 'https://app.test/auth/sso/callback',
        ]);
    }

    public function test_sso_redirect_starts_pkce_flow_and_stores_state(): void
    {
        $response = $this->get(route('sso.redirect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.test/oauth/authorize?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame('client-test', $query['client_id']);
        $this->assertSame(session('sso_state'), $query['state']);
        $this->assertNotEmpty(session('sso_pkce_verifier'));
        // Verifier tidak boleh ikut dikirim ke IdP, hanya challenge-nya
        $this->assertStringNotContainsString(session('sso_pkce_verifier'), $location);
    }

    public function test_sso_callback_with_wrong_state_is_rejected(): void
    {
        $this->withSession(['sso_state' => 'expected', 'sso_pkce_verifier' => 'v'])
            ->get(route('sso.callback', ['code' => 'abc', 'state' => 'forged']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_page_shows_sso_button_only_when_configured(): void
    {
        $this->get(route('login'))->assertSee(route('sso.redirect'), false);

        config(['services.ssoraycorp.client_id' => null]);
        $this->get(route('login'))->assertDontSee(route('sso.redirect'), false);
    }

    public function test_rayacademy_menu_is_shown_only_with_permission(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->enrolledEmployee($user);
        $this->actingAs($user)->get(route('home'))->assertDontSee('https://rayacademy.id/auth/sso/callback', false);

        $user->givePermissionTo(Permission::findOrCreate('rayacademy.view', 'web'));

        $this->actingAs($user)->get(route('home'))
            ->assertSee('https://rayacademy.id/auth/sso/callback', false)
            ->assertSee('brand/icon-rayacademy.png', false);
    }

    private function enrolledEmployee(User $user): void
    {
        $company = Company::create(['code' => 'HMR', 'nama' => 'PT Humora']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        Employee::create([
            'employee_code' => 'K002', 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);
    }
}
