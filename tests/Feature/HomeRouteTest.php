<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeRouteTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledEmployee(User $user): void
    {
        $company = Company::create(['code' => 'HMR', 'nama' => 'PT Humora']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        Employee::create([
            'employee_code' => 'K001', 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_every_user_lands_on_home_after_login(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'email' => null]);
        $this->enrolledEmployee($user);
        $this->post('/login', ['login' => 'K001', 'password' => 'password'])
            ->assertRedirect(route('home', absolute: false));

    }

    public function test_admin_lands_on_home_after_login(): void
    {
        User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'email' => 'admin@humora.test']);

        // Sesi baru (tanpa sesi karyawan sebelumnya)
        $this->post('/login', ['login' => 'admin@humora.test', 'password' => 'password'])
            ->assertRedirect(route('home', absolute: false));
    }

    public function test_home_is_shown_to_employee_and_admin(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->enrolledEmployee($employee);
        $this->actingAs($employee)->get('/')->assertOk()->assertSee(route('absen.lokasi', 'check_in'), false);

        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        // Home berisi menu aksi, ringkasan "Perlu tindakan" hanya ada di dashboard
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Persetujuan Absensi')->assertDontSee('Perlu tindakan');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Perlu tindakan');
    }

    public function test_dashboard_is_limited_to_users_with_dashboard_permission(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->actingAs($employee)->get(route('dashboard'))->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_guest_root_url_goes_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_bottom_nav_home_is_shown_for_employee(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->enrolledEmployee($employee);

        $this->actingAs($employee)->get(route('home'))->assertSee('>Home<', false);
    }
}
