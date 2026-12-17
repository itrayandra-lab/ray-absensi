<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Services\SsoUserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoUserProvisionerTest extends TestCase
{
    use RefreshDatabase;

    private function employeeRow(string $email): Employee
    {
        $company = Company::firstOrCreate(['code' => 'LBS'], ['nama' => 'LABCOS']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        return Employee::create([
            'employee_code' => 'SSO1', 'name' => 'Sari SSO', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'email' => $email,
        ]);
    }

    public function test_new_sso_user_gets_employee_role_and_is_linked_to_employee_by_email(): void
    {
        $employee = $this->employeeRow('sari@example.test');

        $user = app(SsoUserProvisioner::class)->provision([
            'sub' => 'sso-123', 'email' => 'Sari@Example.test', 'name' => 'Sari',
        ]);

        $this->assertSame('sso-123', $user->sso_sub);
        $this->assertTrue($user->hasRole(User::ROLE_EMPLOYEE));
        $this->assertSame(User::ROLE_EMPLOYEE, $user->fresh()->role);
        $this->assertSame($user->id, $employee->fresh()->user_id);
    }

    public function test_existing_user_is_matched_by_sso_sub_even_when_email_changed(): void
    {
        $existing = User::factory()->create(['email' => 'lama@example.test', 'sso_sub' => 'sso-777']);
        $existing->syncRoles(['hr']);

        $user = app(SsoUserProvisioner::class)->provision([
            'sub' => 'sso-777', 'email' => 'baru@example.test', 'name' => 'Nama Baru',
        ]);

        $this->assertSame($existing->id, $user->id);
        $this->assertSame('baru@example.test', $user->email);
        $this->assertTrue($user->hasRole('hr'));
        $this->assertSame(1, User::count());
    }

    public function test_sso_login_reuses_employee_account_that_has_no_email_instead_of_creating_a_duplicate(): void
    {
        // Akun lama dibuat dari data karyawan: login pakai ID karyawan, email akun kosong
        $local = User::create(['name' => 'Achmad Jaelani', 'email' => null, 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = $this->employeeRow('elan.saja@gmail.com');
        $employee->update(['user_id' => $local->id]);

        $user = app(SsoUserProvisioner::class)->provision(['sub' => 'sso-123', 'email' => 'elan.saja@gmail.com', 'name' => 'Achmad Jaelani']);

        $this->assertSame($local->id, $user->id);
        $this->assertSame(1, User::count());
        $this->assertSame('sso-123', $user->fresh()->sso_sub);
    }

    public function test_sso_login_does_not_touch_an_employee_already_linked_to_another_account(): void
    {
        $employee = $this->employeeRow('dobel@example.test');
        $other = User::factory()->create();
        $employee->update(['user_id' => $other->id]);

        $user = app(SsoUserProvisioner::class)->provision(['sub' => 'sso-900', 'email' => 'dobel@example.test']);

        $this->assertSame($other->id, $employee->fresh()->user_id);
        $this->assertNull($user->employee);
    }
}
