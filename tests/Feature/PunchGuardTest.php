<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Karyawan yang lupa check-in tidak boleh punya jam pulang tanpa jam masuk. */
class PunchGuardTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $this->employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Karyawan E001', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_check_out_without_check_in_is_recorded(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 17:00:00', 'Asia/Jakarta'));

        $attendance = app(AttendanceService::class)->checkOut($this->employee, -6.2, 106.8, 'photo.jpg');

        $this->assertNotNull($attendance->check_out_at);
        $this->assertNull($attendance->check_in_at);
    }

    public function test_approving_check_out_only_correction_without_check_in_is_rejected(): void
    {
        // Lupa check-in, lalu hanya mengajukan jam pulang
        $correction = AttendanceCorrection::create([
            'employee_id' => $this->employee->id, 'work_date' => '2026-11-30', 'type' => 'check_out',
            'claimed_check_out' => '17:00', 'reason' => 'Lupa check-in', 'status' => 'pending',
        ]);
        $reviewer = User::factory()->create(['role' => 'super_admin']);

        try {
            app(SubmissionService::class)->decide('correction', $correction, $reviewer, 'approved', 'OK');
            $this->fail('Koreksi jam pulang tanpa jam masuk seharusnya ditolak.');
        } catch (ValidationException) {
            // diharapkan
        }

        $this->assertDatabaseMissing('attendances', ['employee_id' => $this->employee->id, 'check_out_at' => '2026-11-30 17:00:00']);
        $this->assertSame(AttendanceCorrection::STATUS_PENDING, $correction->fresh()->status);
    }
}
