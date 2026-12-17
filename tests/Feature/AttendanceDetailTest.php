<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Detail absensi per karyawan dari halaman Rekap Bulanan. */
class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Branch $branch;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    private function employee(string $code, ?Branch $branch = null): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => ($branch ?? $this->branch)->id, 'work_schedule_id' => $this->schedule->id,
        ]);
    }

    private function admin(array $permissions, ?Branch $branch = null): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => ($branch ?? $this->branch)->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_detail_requires_permission(): void
    {
        $employee = $this->employee('E001');

        $this->actingAs($this->admin(['reports.view']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertForbidden();
    }

    public function test_detail_shows_summary_and_real_punch_times(): void
    {
        $employee = $this->employee('E001');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:20:00', 'check_out_at' => '2026-12-03 17:05:00',
            'status' => Attendance::STATUS_LATE, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Masuk hari kerja')
            ->assertSee('Jumlah telat')
            ->assertSee('08:20')
            ->assertSee('17:05');
    }

    public function test_branch_admin_cannot_open_employee_from_other_branch(): void
    {
        $other = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $employee = $this->employee('E002', $other);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertNotFound();
    }

    public function test_riwayat_uses_payroll_period_too(): void
    {
        $employee = $this->employee('E004');
        $user = User::create(['name' => 'Karyawan E004', 'email' => 'e004@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee->update(['user_id' => $user->id]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-26',
            'check_in_at' => '2026-11-26 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-25',
            'check_in_at' => '2026-11-25 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'semua']))
            ->assertOk()
            ->assertSee('Periode absen', false)
            ->assertSee('26 Nov – 25 Des 2026')
            ->assertDontSee('25 Nov 2026');
    }

    public function test_december_period_starts_on_26_november(): void
    {
        $employee = $this->employee('E003');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-26',
            'check_in_at' => '2026-11-26 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-25',
            'check_in_at' => '2026-11-25 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Periode 26 Nov 2026 – 25 Des 2026')
            ->assertSee('name="yr"', false)
            ->assertSee('name="mo"', false)
            ->assertSee('26 Nov 2026')
            ->assertDontSee('25 Nov 2026');
    }
}