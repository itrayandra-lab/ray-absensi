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
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $this->employee = Employee::create([
            'employee_code' => '20033', 'name' => 'Iman Cangga', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_registration_form_lists_employees_without_account(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Iman Cangga');
    }

    public function test_employee_can_register_by_choosing_name_and_creating_login(): void
    {
        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'email' => 'iman@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'iman@test.id')->firstOrFail();
        $this->assertSame(User::ROLE_EMPLOYEE, $user->role);
        $this->assertSame($user->id, $this->employee->fresh()->user_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_match_the_one_recorded_by_hr(): void
    {
        $this->employee->update(['email' => 'hr@perusahaan.id']);

        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'email' => 'orang-lain@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_name_that_already_has_account_cannot_be_claimed_again(): void
    {
        $user = User::create(['name' => 'Lain', 'email' => 'lain@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $this->employee->update(['user_id' => $user->id]);

        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'email' => 'iman@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('employee_id');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::create(['name' => 'Lain', 'email' => 'iman@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);

        $this->post(route('register.store'), [
            'employee_id' => $this->employee->id,
            'email' => 'iman@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }
}
