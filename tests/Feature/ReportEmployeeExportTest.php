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

/** Rekap bulanan: tombol export per karyawan dan tanpa sticky kolom nama. */
class ReportEmployeeExportTest extends TestCase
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

    private function employee(string $code): Employee
    {
        $user = User::create(['name' => 'User '.$code, 'email' => $code.'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);

        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id, 'user_id' => $user->id,
        ]);
    }

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_row_export_link_only_shows_with_export_permission(): void
    {
        $this->employee('E001');

        $withExport = $this->admin(['reports.view', 'reports.export']);
        $this->actingAs($withExport)->get(route('admin.reports.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('employee_code=E001', false);

        $viewOnly = $this->admin(['reports.view']);
        $this->actingAs($viewOnly)->get(route('admin.reports.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('employee_code=E001', false);
    }

    public function test_export_requires_export_permission(): void
    {
        $this->employee('E001');

        $this->actingAs($this->admin(['reports.view']))
            ->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'E001']))
            ->assertForbidden();
    }

    public function test_detail_export_uses_talenta_columns(): void
    {
        $employee = $this->employee('E001');
        $export = new \App\Exports\AttendanceDetailExport($employee, [[
            'date' => \Illuminate\Support\Carbon::parse('2026-11-26'), 'label' => 'Hadir', 'kehadiran' => 'Hadir', 'ketepatan' => 'Tepat waktu',
            'in' => '08:00', 'out' => '17:00', 'duration' => 9.0, 'payroll' => 1, 'ot_hours' => 0, 'ot_in' => null, 'ot_out' => null,
            'hours' => '08:00–17:00', 'leave_type' => null, 'pending' => false, 'noPunch' => false, 'hasPunch' => true,
        ]]);

        $this->assertSame('Employee ID*', $export->headings()[0]);
        $this->assertCount(22, $export->headings());
        $row = $export->array()[0];
        $this->assertSame('E001', $row[0]);
        $this->assertSame('2026-11-26', $row[2]);
        $this->assertSame('08:00', $row[6]);
        $this->assertSame('H', $row[8]);
        $this->assertSame('08:00', $row[9]);
        $this->assertSame('Kantor A', $row[21]);
    }

    public function test_single_employee_export_returns_file_and_unknown_code_is_404(): void
    {
        $this->employee('E001');
        $this->employee('E002');
        $admin = $this->admin(['reports.view', 'reports.export']);

        $this->actingAs($admin)->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'E001']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=detail-absensi-E001-2026-12.xlsx');

        $this->actingAs($admin)->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'NOPE']))
            ->assertNotFound();
    }
}