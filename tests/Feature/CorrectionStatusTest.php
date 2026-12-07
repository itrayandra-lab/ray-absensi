<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Koreksi jam masuk yang disetujui harus memperbarui status keterlambatan. */
class CorrectionStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_earlier_check_in_clears_late_status(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00', 'Asia/Jakarta'));

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Kantor', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $employee = Employee::create([
            'employee_code' => 'E500', 'name' => 'Sari', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);

        // Absen masuk pukul 09:00, sehingga tercatat terlambat
        $attendance = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => Carbon::parse('2026-12-03 09:00', 'Asia/Jakarta'),
            'status' => Attendance::STATUS_LATE, 'approval_status' => 'auto',
        ]);

        // Karyawan mengajukan jam masuk 07:50, lalu disetujui admin
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-03', 'type' => 'check_in',
            'claimed_check_in' => '07:50', 'reason' => 'Mesin error', 'status' => 'pending',
        ]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN]);

        app(SubmissionService::class)->decide('correction', $correction, $admin, 'approved', null);

        $attendance->refresh();
        $this->assertSame('07:50', $attendance->check_in_at->format('H:i'));
        $this->assertSame(Attendance::STATUS_ON_TIME, $attendance->status);

        Carbon::setTestNow();
    }

    /** Alur lewat HTTP: karyawan mengajukan, admin menyetujui, status harus ikut berubah. */
    public function test_http_flow_approval_updates_late_status(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00', 'Asia/Jakarta'));

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Kantor', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $employeeUser = User::create(['name' => 'Sari', 'email' => 'sari@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = Employee::create([
            'employee_code' => 'E501', 'name' => 'Sari', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $employeeUser->id,
        ]);
        $attendance = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => Carbon::parse('2026-12-03 09:00', 'Asia/Jakarta'),
            'status' => Attendance::STATUS_LATE, 'approval_status' => 'auto',
        ]);

        $this->actingAs($employeeUser)->post(route('pengajuan.correction'), [
            'work_date' => '2026-12-03', 'type' => 'check_in', 'claimed_check_in' => '07:50', 'reason' => 'Mesin error',
        ])->assertRedirect();

        $correction = AttendanceCorrection::where('employee_id', $employee->id)->firstOrFail();

        $admin = User::create(['name' => 'Admin', 'email' => 'admin2@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN]);
        foreach (['admin.access', 'submissions.review', 'data.all_branches'] as $perm) {
            \Spatie\Permission\Models\Permission::findOrCreate($perm, 'web');
        }
        $admin->givePermissionTo(['admin.access', 'submissions.review', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.pengajuan.decide', ['type' => 'correction', 'id' => $correction->id]), [
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame('approved', $correction->fresh()->status);
        $this->assertSame('07:50', $attendance->check_in_at->format('H:i'));
        $this->assertSame(Attendance::STATUS_ON_TIME, $attendance->status);

        Carbon::setTestNow();
    }
}
