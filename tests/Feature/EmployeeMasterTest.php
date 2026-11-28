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
    private Branch $branch;
    private Branch $otherBranch;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'LCA', 'nama' => 'PT Lunaray Cahya Abadi']);
        $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->otherBranch = Branch::create(['company_id' => $this->company->id, 'name' => 'Pabrik', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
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
            'branch_id' => $this->branch->id,
            'work_schedule_id' => $this->schedule->id,
            'position_id' => null,
        ], $overrides);
    }

    public function test_employee_identity_is_stored_locally_and_exposed_through_accessors(): void
    {
        $division = Division::create(['code' => 'CRT', 'name' => 'Creative']);
        $employee = Employee::create([
            'employee_code' => '26131', 'name' => 'Achmad Fridayu', 'company_id' => $this->company->id,
            'division_id' => $division->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id,
        ]);

        $employee->refresh();
        $this->assertSame('26131', $employee->employee_code);
        $this->assertSame('Achmad Fridayu', $employee->name);
        $this->assertSame('Creative', $employee->division_name);
        $this->assertSame('PT Lunaray Cahya Abadi', $employee->company_name);
        $this->assertTrue($employee->isEnrolled());
    }

    public function test_employee_without_branch_and_schedule_is_not_enrolled(): void
    {
        $employee = Employee::create([
            'employee_code' => '30002', 'name' => 'Belum Diatur', 'company_id' => $this->company->id, 'status' => 'Active',
        ]);

        $this->assertFalse($employee->isEnrolled());
    }

    public function test_super_admin_can_create_employee_with_identity_and_attendance_settings(): void
    {
        $admin = User::create([
            'name' => 'Super', 'email' => 'super@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'employee_code' => '30001', 'name' => 'Sari Dewi', 'branch_id' => $this->branch->id,
        ]);
    }

    public function test_branch_admin_cannot_place_employee_in_other_branch(): void
    {
        $this->actingAs($this->branchAdmin())->post(route('admin.employees.store'), $this->payload([
            'branch_id' => $this->otherBranch->id, // dicoba ke cabang lain
        ]))->assertSessionHasNoErrors();

        // Cabang dipaksa ke cabang admin, bukan cabang yang dikirim
        $this->assertDatabaseHas('employees', ['employee_code' => '30001', 'branch_id' => $this->branch->id]);
    }

    public function test_employee_code_must_be_unique(): void
    {
        $admin = User::create([
            'name' => 'Super', 'email' => 'super@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN,
        ]);
        Employee::create([
            'employee_code' => '30001', 'name' => 'Sudah Ada', 'company_id' => $this->company->id, 'status' => 'Active',
        ]);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload())
            ->assertSessionHasErrors('employee_code');
    }

    public function test_employee_not_enrolled_cannot_open_attendance_page(): void
    {
        $user = User::create([
            'name' => 'Karyawan', 'email' => 'karyawan@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE,
        ]);
        $employee = Employee::create([
            'employee_code' => '30003', 'name' => 'Belum Diatur', 'company_id' => $this->company->id, 'status' => 'Active',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('absen.show'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }
}
