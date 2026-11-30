<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $branch->companies()->sync([$company->id]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $this->employee = Employee::create([
            'employee_code' => '20033', 'name' => 'Iman Cangga', 'company_id' => $company->id, 'status' => 'Active',
            'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_registration_form_lists_employees_and_has_no_email_field(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Iman Cangga')
            ->assertSee('20033')
            ->assertDontSee('name="email"', false);
    }

    public function test_employee_registers_by_choosing_name_without_email(): void
    {
        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('home'));

        $user = User::whereHas('employee', fn ($q) => $q->where('employee_code', '20033'))->firstOrFail();
        $this->assertNull($user->email);
        $this->assertSame(User::ROLE_EMPLOYEE, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registered_employee_can_login_with_employee_id(): void
    {
        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);
        auth()->logout();

        $this->post('/login', ['login' => '20033', 'password' => 'rahasia123'])
            ->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);
        auth()->logout();

        $this->post('/login', ['login' => '20033', 'password' => 'salah-banget'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_name_that_already_has_account_cannot_be_claimed_again(): void
    {
        $user = User::create(['name' => 'Lain', 'email' => 'lain@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $this->employee->update(['user_id' => $user->id]);

        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('employee_id');

        $this->assertDatabaseCount('users', 1);
    }
}
