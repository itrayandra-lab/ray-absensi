<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeDetailTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): Employee
    {
        $company = Company::create(['code' => 'LBS', 'nama' => 'LABCOS']);
        $branch = Branch::create(['name' => 'Kantor Pusat', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        return Employee::create([
            'employee_code' => 'D100', 'name' => 'Dewi Detail', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'nik' => '3214025103010006', 'citizen_address' => 'Jl. Melati No. 9',
        ]);
    }

    private function hr(array $permissions): User
    {
        $user = User::factory()->create();
        $user->syncRoles([]);
        $user->syncPermissions([]);
        $user->givePermissionTo(array_merge(['admin.access', 'employees.manage', 'data.all_branches'], $permissions));

        return $user;
    }

    public function test_detail_shows_employee_data_and_hides_sensitive_without_permission(): void
    {
        $employee = $this->employee();

        $this->actingAs($this->hr([]))->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertSee('Dewi Detail')
            ->assertSee('Jl. Melati No. 9')
            ->assertDontSee('3214025103010006')
            ->assertSee('Butuh izin');

        $this->actingAs($this->hr(['employees.sensitive']))->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertSee('3214025103010006');
    }

    public function test_employee_list_actions_are_in_a_dropdown(): void
    {
        $employee = $this->employee();

        $this->actingAs($this->hr([]))->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Aksi')
            ->assertSee(route('admin.employees.show', $employee), false)
            ->assertSee(route('admin.employees.edit', $employee), false);
    }

    public function test_detail_is_forbidden_outside_branch_scope(): void
    {
        $employee = $this->employee();
        $other = Branch::create(['name' => 'Cabang Lain', 'latitude' => -7, 'longitude' => 107, 'radius_meter' => 100]);
        $user = $this->hr([]);
        $user->forceFill(['branch_id' => $other->id])->save();
        $user->givePermissionTo('employees.manage');
        $user->revokePermissionTo('data.all_branches');

        $this->actingAs($user)->get(route('admin.employees.show', $employee))->assertForbidden();
    }
}