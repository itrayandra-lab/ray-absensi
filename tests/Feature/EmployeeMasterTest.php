<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeMasterTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Company $otherCompany;
    private Branch $branch;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'LCA', 'nama' => 'PT Lunaray Cahya Abadi']);
        $this->otherCompany = Company::create(['code' => 'XXX', 'nama' => 'PT Lain']);
        $this->branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    private function superAdmin(): User
    {
        return User::create(['name' => 'Super', 'email' => 'super@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN]);
    }

    private function branchAdmin(): User
    {
        return User::create([
            'name' => 'Admin Cabang', 'email' => 'cabang@test.id', 'password' => 'password',
            'role' => User::ROLE_BRANCH_ADMIN, 'branch_id' => $this->branch->id,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_code' => '30001',
            'name' => 'Sari Dewi',
            'company_id' => $this->company->id,
            'division_id' => null,
            'status' => 'Active',
            'work_schedule_id' => $this->schedule->id,
            'position_id' => null,
            'branch_id' => $this->branch->id, 'branch_ids' => [],
        ], $overrides);
    }

    public function test_employee_identity_is_stored_locally_and_exposed_through_accessors(): void
    {
        $division = Division::create(['code' => 'CRT', 'name' => 'Creative']);
        $employee = Employee::create([
            'employee_code' => '26131', 'name' => 'Achmad Fridayu', 'company_id' => $this->company->id,
            'division_id' => $division->id, 'status' => 'Active', 'work_schedule_id' => $this->schedule->id,
        ]);

        $employee->refresh();
        $this->assertSame('26131', $employee->employee_code);
        $this->assertSame('Creative', $employee->division_name);
        $this->assertSame('PT Lunaray Cahya Abadi', $employee->company_name);
    }

    public function test_home_branch_counts_as_allowed_without_extra_setting(): void
    {
        $employee = Employee::create([
            'employee_code' => '30002', 'name' => 'Budi', 'company_id' => $this->company->id,
            'status' => 'Active', 'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id,
        ]);

        $this->assertSame($this->branch->id, $employee->homeBranch()?->id);
        $this->assertTrue($employee->isEnrolled());
    }

    public function test_employee_without_schedule_or_matching_company_is_not_enrolled(): void
    {
        $noSchedule = Employee::create([
            'employee_code' => '30003', 'name' => 'Tanpa Jadwal', 'company_id' => $this->company->id, 'status' => 'Active',
        ]);
        $noBranch = Employee::create([
            'employee_code' => '30004', 'name' => 'Perusahaan Lain', 'company_id' => $this->otherCompany->id,
            'status' => 'Active', 'work_schedule_id' => $this->schedule->id,
        ]);

        $this->assertFalse($noSchedule->isEnrolled());
        $this->assertFalse($noBranch->isEnrolled());
    }

    public function test_super_admin_can_create_employee_with_branch(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.employees.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'employee_code' => '30001', 'company_id' => $this->company->id, 'work_schedule_id' => $this->schedule->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_employee_needs_home_branch(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.employees.store'), $this->payload(['branch_id' => null]))
            ->assertSessionHasErrors('branch_id');
    }

    public function test_branch_admin_cannot_edit_employee_outside_their_branch(): void
    {
        $outsider = Employee::create([
            'employee_code' => '30005', 'name' => 'Luar Cabang', 'company_id' => $this->otherCompany->id,
            'status' => 'Active', 'work_schedule_id' => $this->schedule->id,
        ]);

        $this->actingAs($this->branchAdmin())->get(route('admin.employees.edit', $outsider))
            ->assertForbidden();
    }

    public function test_branch_admin_sees_employees_whose_branch_is_their_branch(): void
    {
        Employee::create([
            'employee_code' => '30006', 'name' => 'Dalam Cabang', 'company_id' => $this->company->id,
            'status' => 'Active', 'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id,
        ]);

        $this->actingAs($this->branchAdmin())->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Dalam Cabang');
    }

    public function test_employee_code_must_be_unique(): void
    {
        Employee::create([
            'employee_code' => '30001', 'name' => 'Sudah Ada', 'company_id' => $this->company->id, 'status' => 'Active',
        ]);

        $this->actingAs($this->superAdmin())->post(route('admin.employees.store'), $this->payload())
            ->assertSessionHasErrors('employee_code');
    }

    public function test_employee_not_enrolled_cannot_open_attendance_page(): void
    {
        $user = User::create(['name' => 'Karyawan', 'email' => 'karyawan@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Employee::create([
            'employee_code' => '30007', 'name' => 'Belum Diatur', 'company_id' => $this->otherCompany->id, 'status' => 'Active',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('absen.show'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }
}
