<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Karyawan baru otomatis punya akun user (username = ID karyawan) yang muncul di Pengguna & Akses. */
class EmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::create(['name' => 'HR', 'email' => 'hr@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (['admin.access', 'employees.manage', 'data.all_branches'] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    private function payload(array $extra = []): array
    {
        $company = Company::firstOrCreate(['code' => 'AAA'], ['nama' => 'PT A']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor A'], ['company_id' => $company->id, 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        return array_merge([
            'employee_code' => '30001', 'name' => 'Budi Baru', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'status' => 'Active',
        ], $extra);
    }

    public function test_new_employee_gets_a_user_account_without_email(): void
    {
        $this->actingAs($this->admin())->post(route('admin.employees.store'), $this->payload())->assertRedirect();

        $employee = Employee::where('employee_code', '30001')->firstOrFail();
        $user = User::findOrFail($employee->user_id);
        $this->assertSame('30001', $user->username);
        $this->assertNull($user->email);
        $this->assertTrue($user->hasRole(User::ROLE_EMPLOYEE));
    }

    public function test_new_employee_account_ignores_login_email_and_password_from_the_form(): void
    {
        // Email login dan password awal tidak dibuat di form karyawan lagi; akun dibuat
        // otomatis dengan email kosong dan password acak (SSO / reset password).
        $this->actingAs($this->admin())->post(route('admin.employees.store'), $this->payload([
            'login_email' => 'budi@test.id', 'password' => 'rahasia123',
        ]))->assertRedirect();

        $user = User::where('username', '30001')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('rahasia123', $user->password));
    }

    public function test_editing_employee_without_account_does_not_force_one(): void
    {
        $admin = $this->admin();
        $payload = $this->payload();
        $employee = Employee::create(array_merge(
            ['employee_code' => '30002', 'name' => 'Tanpa Akun', 'company_id' => $payload['company_id'], 'status' => 'Active', 'branch_id' => $payload['branch_id']]
        ));

        $edit = array_merge($payload, ['employee_code' => '30002', 'name' => 'Tanpa Akun Baru']);
        $this->actingAs($admin)->put(route('admin.employees.update', $employee), $edit)->assertRedirect();
        $this->assertNull($employee->fresh()->user_id);

        // Form karyawan tidak lagi membuat akun: email/password awal diabaikan, akun dibuat di Pengguna & Akses
        $this->put(route('admin.employees.update', $employee), array_merge($edit, ['login_email' => 'tanpa@test.id', 'password' => 'rahasia123']))->assertRedirect();
        $this->assertNull($employee->fresh()->user_id);
    }

    public function test_editing_is_not_blocked_when_another_account_holds_the_username(): void
    {
        $admin = $this->admin();
        $payload = $this->payload();
        // Akun lama (mis. duplikat SSO) memegang username 30003, sedangkan karyawan terhubung ke akun lain
        User::create(['name' => 'Lama', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'username' => '30003']);
        $linked = User::create(['name' => 'Budi', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'email' => 'budi@test.id']);
        $employee = Employee::create(['employee_code' => '30003', 'name' => 'Budi', 'company_id' => $payload['company_id'], 'status' => 'Active', 'branch_id' => $payload['branch_id'], 'user_id' => $linked->id]);

        $this->actingAs($admin)->put(route('admin.employees.update', $employee), array_merge($payload, ['employee_code' => '30003', 'name' => 'Budi Edit']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Budi Edit', $employee->fresh()->name);
        $this->assertNull($linked->fresh()->username);
    }

    public function test_employee_code_already_used_as_username_is_rejected(): void
    {
        $this->actingAs($this->admin());
        User::create(['name' => 'Lama', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'username' => '30001']);

        $this->post(route('admin.employees.store'), $this->payload())->assertSessionHasErrors('employee_code');
    }
}
