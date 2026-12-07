<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Cabang absen diatur per karyawan (bukan dari perusahaan). */
class EmployeeBranchAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private Branch $kantor;
    private Branch $siteB;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->companyA = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->companyB = Company::create(['code' => 'BBB', 'nama' => 'PT B']);
        $this->kantor = Branch::create(['name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->siteB = Branch::create(['name' => 'Site B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(string $code, Company $company, array $branches = []): Employee
    {
        $employee = Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $this->kantor->id, 'work_schedule_id' => $this->schedule->id,
        ]);
        $employee->permittedBranches()->attach($branches);

        return $employee;
    }

    private function admin(array $permissions, ?Branch $scope = null): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $scope?->id]);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_code' => 'E100', 'name' => 'Budi', 'company_id' => $this->companyA->id, 'status' => 'Active',
            'work_schedule_id' => $this->schedule->id, 'branch_id' => $this->kantor->id, 'branch_ids' => [],
        ], $overrides);
    }

    public function test_employee_can_check_in_at_branch_assigned_to_them_even_of_another_company(): void
    {
        $employee = $this->employee('E001', $this->companyA, [$this->siteB->id]);

        $a = app(AttendanceService::class)->checkIn($employee, -6.3, 106.9, 'photo.jpg');

        $this->assertSame($this->siteB->id, $a->branch_id);
        $this->assertFalse($a->flag_out_of_radius);
    }

    public function test_company_does_not_grant_branch_access(): void
    {
        // Perusahaan B tidak lagi membuka cabang apa pun: karyawan hanya bisa di cabang yang dipilih untuknya
        $employee = $this->employee('E002', $this->companyB);

        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkIn($employee, -6.3, 106.9, 'photo.jpg');
    }

    public function test_branch_form_no_longer_takes_companies(): void
    {
        $admin = $this->admin(['branches.manage', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.branches.store'), [
            'name' => 'Gudang', 'latitude' => -6.5, 'longitude' => 106.5, 'radius_meter' => 150,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('branches', ['name' => 'Gudang', 'radius_meter' => 150]);
    }

    public function test_employee_form_saves_home_branch_and_extra_branches(): void
    {
        $admin = $this->admin(['employees.manage', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload([
            'branch_id' => $this->siteB->id, 'branch_ids' => [$this->kantor->id],
        ]))->assertSessionHasNoErrors();

        $employee = Employee::where('employee_code', 'E100')->firstOrFail();
        $this->assertSame($this->siteB->id, $employee->branch_id);
        $this->assertEqualsCanonicalizing([$this->siteB->id, $this->kantor->id], $employee->permittedBranches()->pluck('branches.id')->all());

        // Edit: pilihan cabang diganti
        $this->actingAs($admin)->put(route('admin.employees.update', $employee), $this->payload([
            'branch_id' => $this->kantor->id, 'branch_ids' => [],
        ]))->assertSessionHasNoErrors();

        $employee->refresh();
        $this->assertSame($this->kantor->id, $employee->branch_id);
        $this->assertSame([$this->kantor->id], $employee->permittedBranches()->pluck('branches.id')->all());
    }

    public function test_home_branch_is_required(): void
    {
        $admin = $this->admin(['employees.manage', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload(['branch_id' => null]))
            ->assertSessionHasErrors('branch_id');
    }

    public function test_bebas_lokasi_ignores_extra_branches_when_saved(): void
    {
        $admin = $this->admin(['employees.manage', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload([
            'employee_code' => 'M200', 'bebas_lokasi' => '1', 'branch_ids' => [$this->siteB->id],
        ]))->assertSessionHasNoErrors();

        $employee = Employee::where('employee_code', 'M200')->firstOrFail();
        $this->assertTrue($employee->bebas_lokasi);
        $this->assertSame([$this->kantor->id], $employee->permittedBranches()->pluck('branches.id')->all());
    }

    public function test_branch_admin_cannot_save_employee_outside_their_branch(): void
    {
        $admin = $this->admin(['employees.manage'], $this->kantor);

        $this->actingAs($admin)->post(route('admin.employees.store'), $this->payload(['branch_id' => $this->siteB->id]))
            ->assertForbidden();
        $this->assertDatabaseMissing('employees', ['employee_code' => 'E100']);
    }

    public function test_bebas_lokasi_still_allows_check_in_anywhere(): void
    {
        $employee = $this->employee('M001', $this->companyA, []);
        $employee->update(['bebas_lokasi' => true]);

        $a = app(AttendanceService::class)->checkIn($employee, -7.0, 110.0, 'photo.jpg');

        $this->assertInstanceOf(Attendance::class, $a);
        $this->assertNotNull($a->check_in_at);
    }
}
