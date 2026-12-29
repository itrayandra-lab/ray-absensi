<?php

namespace Tests\Feature;

use App\Exports\AttendanceLogExport;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AttendanceLogExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access', 'data.all_branches'], $permissions));

        return $user;
    }

    public function test_export_requires_its_own_permission(): void
    {
        $this->actingAs($this->admin(['attendance.logs.view']))->get(route('admin.logs.export'))->assertForbidden();
    }

    public function test_export_downloads_xlsx_for_permitted_user(): void
    {
        $response = $this->actingAs($this->admin(['attendance.logs.view', 'attendance.logs.export']))
            ->get(route('admin.logs.export', ['from' => '2026-12-01', 'to' => '2026-12-05']));

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=log-absensi-2026-12-01-2026-12-05.xlsx');
    }

    public function test_export_and_log_page_show_day_off_and_overtime_hours(): void
    {
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Cabang A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $employee = Employee::create([
            'employee_code' => 'A001', 'name' => 'Budi Log', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);
        // Jumat 2026-11-27 = hari kerja tanpa lembur; Sabtu 2026-11-28 = day off (jadwal Sen–Jum) + lembur 2,5 jam
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => '2026-11-27',
            'check_in_at' => '2026-11-27 08:00:00', 'check_out_at' => '2026-11-27 17:00:00',
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => '2026-11-28',
            'check_in_at' => '2026-11-28 08:00:00', 'check_out_at' => '2026-11-28 19:30:00',
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        OvertimeRequest::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-28', 'start_time' => '17:00', 'end_time' => '19:30',
            'hours' => 2.5, 'reason' => 'Selesaikan pekerjaan', 'status' => 'approved', 'spl_number' => '99/SPL/XI/2026',
        ]);

        $export = new AttendanceLogExport(Attendance::with(['employee.company', 'employee.workSchedule.days', 'branch'])
            ->whereDate('work_date', '>=', '2026-11-27')->whereDate('work_date', '<=', '2026-11-28')->orderBy('work_date'));
        $this->assertSame('Jenis Hari', $export->headings()[10]);
        $this->assertSame('Jam Lembur (jam)', $export->headings()[11]);
        $rows = collect($export->array());
        $friday = $rows->first(fn ($r) => $r[0] === '2026-11-27');
        $saturday = $rows->first(fn ($r) => $r[0] === '2026-11-28');
        $this->assertNotNull($friday, 'Tanggal di export: '.json_encode($rows->pluck(0)));
        $this->assertNotNull($saturday, 'Tanggal di export: '.json_encode($rows->pluck(0)));
        $this->assertSame('Hari Kerja', $friday[10]);
        $this->assertEmpty($friday[11]);
        $this->assertSame('Day Off', $saturday[10]);
        $this->assertEquals(2.5, $saturday[11]);

        $this->actingAs($this->admin(['attendance.logs.view', 'attendance.logs.export']))
            ->get(route('admin.logs.index', ['from' => '2026-11-28', 'to' => '2026-11-28']))
            ->assertOk()
            ->assertSee('Day Off')
            ->assertSee('Lembur 2.5 jam')
            ->assertSee('99/SPL/XI/2026')
            ->assertDontSee('SPL-TEST');
    }

    public function test_log_page_shows_export_button_only_with_permission(): void
    {
        $this->actingAs($this->admin(['attendance.logs.view']))->get(route('admin.logs.index'))
            ->assertDontSee(route('admin.logs.export'), false);

        $this->actingAs($this->admin(['attendance.logs.view', 'attendance.logs.export']))->get(route('admin.logs.index'))
            ->assertSee(route('admin.logs.export'), false);
    }
}
