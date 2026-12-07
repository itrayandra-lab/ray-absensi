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

/** Karyawan dari data lama (cabang utama, perusahaan, jam kerja kosong) harus tetap bisa dibuka dan diedit. */
class EmployeeEditRobustnessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create(['name' => 'Admin', 'email' => 'admin-edit@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (['admin.access', 'data.all_branches', 'employees.manage'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $user->givePermissionTo(['admin.access', 'data.all_branches', 'employees.manage']);

        return $user;
    }

    public function test_legacy_employee_without_home_branch_can_be_opened_and_edited(): void
    {
        $admin = $this->admin();
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        // Data lama: cabang utama, perusahaan, divisi, jabatan, dan jam kerja kosong
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $legacy = Employee::create(['employee_code' => 'L001', 'name' => 'Lama', 'status' => 'Active', 'branch_id' => null, 'company_id' => $company->id]);
        $legacy->permittedBranches()->attach($branch->id);

        $this->actingAs($admin)->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee(route('admin.employees.edit', $legacy), false);

        $this->actingAs($admin)->get(route('admin.employees.edit', $legacy))->assertOk();

        // Cabang utama kosong diisi saat disimpan, dan tidak ada error
        $this->actingAs($admin)->put(route('admin.employees.update', $legacy), [
            'employee_code' => 'L001', 'name' => 'Lama', 'status' => 'Active', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'branch_ids' => [], 'work_schedule_id' => null,
        ])->assertSessionHasNoErrors();
        $this->assertSame($branch->id, $legacy->fresh()->branch_id);
    }

    /** Perusahaan kosong pada data lama harus ditolak dengan pesan yang jelas, bukan error server. */
    public function test_missing_company_is_rejected_with_clear_message(): void
    {
        $admin = $this->admin();
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $legacy = Employee::create(['employee_code' => 'L003', 'name' => 'Tanpa PT', 'status' => 'Active', 'branch_id' => $branch->id]);

        $this->actingAs($admin)->put(route('admin.employees.update', $legacy), [
            'employee_code' => 'L003', 'name' => 'Tanpa PT', 'status' => 'Active', 'branch_id' => $branch->id, 'branch_ids' => [],
        ])->assertSessionHasErrors(['company_id' => 'Perusahaan wajib diisi.']);
    }

    public function test_employee_with_company_schedule_and_login_can_be_updated(): void
    {
        $admin = $this->admin();
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Kantor', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $user = User::create(['name' => 'Sari', 'email' => 'sari-edit@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = Employee::create([
            'employee_code' => 'L002', 'name' => 'Sari', 'status' => 'Active', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $user->id,
        ]);

        $this->actingAs($admin)->get(route('admin.employees.edit', $employee))->assertOk();

        $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'employee_code' => 'L002', 'name' => 'Sari Baru', 'status' => 'Active', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'branch_ids' => [], 'work_schedule_id' => $schedule->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.index'));

        $this->assertSame('Sari Baru', $employee->fresh()->name);
    }
}
