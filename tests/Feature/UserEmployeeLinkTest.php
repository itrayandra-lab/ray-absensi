<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Menghubungkan akun pengguna ke data karyawan yang terputus. */
class UserEmployeeLinkTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions): User
    {
        $admin = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (array_merge(['admin.access', 'users.manage'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    private function employee(string $code, ?int $userId = null): Employee
    {
        $company = Company::firstOrCreate(['code' => 'AAA'], ['nama' => 'PT A']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor A'], ['company_id' => $company->id, 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        return Employee::create(['employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $company->id, 'branch_id' => $branch->id, 'status' => 'Active', 'user_id' => $userId]);
    }

    private function sso(): User
    {
        return User::create(['name' => 'Akun SSO', 'email' => 'sso@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
    }

    public function test_requires_link_permission(): void
    {
        $user = $this->sso();
        $employee = $this->employee('40001');

        $this->actingAs($this->admin([]))->put(route('admin.users.employee', $user), ['employee_id' => $employee->id])->assertForbidden();
        $this->assertNull($employee->fresh()->user_id);
    }

    public function test_links_free_employee_and_sets_username(): void
    {
        $user = $this->sso();
        $employee = $this->employee('40001');
        $admin = $this->admin(['users.link_employee']);

        $this->actingAs($admin)->get(route('admin.users.edit', $user))->assertOk()->assertSee('40001');
        $this->put(route('admin.users.employee', $user), ['employee_id' => $employee->id])->assertRedirect();

        $this->assertSame($user->id, $employee->fresh()->user_id);
        $this->assertSame('40001', $user->fresh()->username);
    }

    public function test_relinking_releases_the_previous_employee(): void
    {
        $user = $this->sso();
        $old = $this->employee('40001', $user->id);
        $new = $this->employee('40002');

        $this->actingAs($this->admin(['users.link_employee']))->put(route('admin.users.employee', $user), ['employee_id' => $new->id])->assertRedirect();

        $this->assertNull($old->fresh()->user_id);
        $this->assertSame($user->id, $new->fresh()->user_id);
        $this->assertSame('40002', $user->fresh()->username);
    }

    public function test_empty_selection_disconnects_the_employee(): void
    {
        $user = $this->sso();
        $employee = $this->employee('40001', $user->id);
        $user->forceFill(['username' => '40001'])->save();

        $this->actingAs($this->admin(['users.link_employee']))->put(route('admin.users.employee', $user), ['employee_id' => ''])->assertRedirect();

        $this->assertNull($employee->fresh()->user_id);
        $this->assertNull($user->fresh()->username);
    }

    public function test_employee_already_linked_to_another_account_is_rejected(): void
    {
        $user = $this->sso();
        $other = User::create(['name' => 'Lain', 'email' => 'lain@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = $this->employee('40001', $other->id);

        $this->actingAs($this->admin(['users.link_employee']))->put(route('admin.users.employee', $user), ['employee_id' => $employee->id])
            ->assertSessionHasErrors('employee_id');

        $this->assertSame($other->id, $employee->fresh()->user_id);
    }
}
