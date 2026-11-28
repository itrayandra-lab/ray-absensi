<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\BusinessTrip;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\RecapService;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubmissionFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private Branch $homeA;
    private Branch $siteB;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->companyA = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->companyB = Company::create(['code' => 'BBB', 'nama' => 'PT B']);
        $this->homeA = Branch::create(['company_id' => $this->companyA->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->siteB = Branch::create(['company_id' => $this->companyB->id, 'name' => 'Site B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(string $code = 'E001'): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->companyA->id, 'status' => 'Active',
            'branch_id' => $this->homeA->id, 'work_schedule_id' => $this->schedule->id,
        ]);
    }

    public function test_employee_can_check_in_at_permitted_branch_of_another_company(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta')); // Senin
        $employee = $this->employee();
        $employee->permittedBranches()->attach($this->siteB->id);

        // Berada di Site B (perusahaan lain), padahal cabang utama di Kantor A
        $a = app(AttendanceService::class)->checkIn($employee, -6.3, 106.9, 'photo.jpg');

        $this->assertSame($this->siteB->id, $a->branch_id);
        $this->assertFalse($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_AUTO, $a->approval_status);
    }

    public function test_check_in_at_location_not_permitted_is_flagged_for_home_branch(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();

        // Di Site B, tapi tidak diizinkan untuk karyawan ini
        $a = app(AttendanceService::class)->checkIn($employee, -6.3, 106.9, 'photo.jpg');

        $this->assertSame($this->homeA->id, $a->branch_id);
        $this->assertTrue($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
    }

    public function test_approved_business_trip_bypasses_radius(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-11-30', 'end_date' => '2026-12-02',
            'destination' => 'Surabaya', 'status' => 'approved',
        ]);

        // Jauh di luar radius, tapi sedang dinas yang disetujui
        $a = app(AttendanceService::class)->checkIn($employee, -7.0, 110.0, 'photo.jpg');

        $this->assertSame(Attendance::STATUS_DINAS, $a->status);
        $this->assertFalse($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_AUTO, $a->approval_status);
    }

    public function test_pending_business_trip_does_not_bypass_radius(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-11-30', 'end_date' => '2026-12-02',
            'destination' => 'Surabaya', 'status' => 'pending',
        ]);

        $a = app(AttendanceService::class)->checkIn($employee, -7.0, 110.0, 'photo.jpg');

        $this->assertTrue($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
    }

    public function test_check_in_on_holiday_is_flagged_for_review(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta')); // Selasa
        Holiday::create(['date' => '2026-12-01', 'name' => 'Libur Test', 'branch_id' => null]);
        $employee = $this->employee();

        $a = app(AttendanceService::class)->checkIn($employee, -6.2, 106.8, 'photo.jpg');

        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
        $this->assertStringContainsString('hari libur', $a->approval_note);
    }

    public function test_approved_correction_creates_attendance_with_status(): void
    {
        $employee = $this->employee();
        $reviewer = User::create([
            'name' => 'HR', 'email' => 'hr@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-27', 'type' => 'check_in',
            'claimed_check_in' => '08:30', 'reason' => 'HP mati', 'status' => 'pending',
        ]);

        app(SubmissionService::class)->decide('correction', $correction, $reviewer, 'approved', 'OK');

        $a = Attendance::where('employee_id', $employee->id)->whereDate('work_date', '2026-11-27')->first();
        $this->assertNotNull($a);
        $this->assertSame(Attendance::STATUS_LATE, $a->status); // masuk 08:30, batas 08:00
        $this->assertSame(Attendance::APPROVAL_APPROVED, $a->approval_status);
        $this->assertSame('approved', $correction->fresh()->status);
    }

    public function test_correction_window_is_limited_to_configured_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        $user = User::create([
            'name' => 'Karyawan', 'email' => 'k@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE,
        ]);
        $employee->update(['user_id' => $user->id]);

        // Lebih dari sebulan ke belakang, di luar batas pengajuan
        $this->actingAs($user)->post(route('pengajuan.correction'), [
            'work_date' => '2026-10-20', 'type' => 'check_in', 'claimed_check_in' => '08:00', 'reason' => 'Lupa',
        ])->assertSessionHasErrors('work_date');

        $this->assertSame(0, AttendanceCorrection::count());
    }

    public function test_recap_excludes_holiday_and_counts_trip_and_leave_instead_of_alpha(): void
    {
        // Rekap November 2026, hari ini 2 Desember. Senin–Jumat = 21 hari.
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();

        Holiday::create(['date' => '2026-11-02', 'name' => 'Libur 1', 'branch_id' => null]); // Senin, libur
        BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-11-03', 'end_date' => '2026-11-04',
            'destination' => 'Bandung', 'status' => 'approved',
        ]);
        LeaveRequest::create([
            'employee_id' => $employee->id, 'type' => 'sakit', 'start_date' => '2026-11-05', 'end_date' => '2026-11-05',
            'status' => 'approved',
        ]);

        $row = collect(app(RecapService::class)->monthlyRecap('2026-11', $this->homeA->id))->firstWhere('employee_code', 'E001');

        $this->assertSame(20, $row['work_days']); // 21 dikurangi 1 hari libur
        $this->assertSame(2, $row['dinas']);
        $this->assertSame(1, $row['leave']);
        $this->assertSame(17, $row['alpha']); // 20 - 2 dinas - 1 izin
    }
}
