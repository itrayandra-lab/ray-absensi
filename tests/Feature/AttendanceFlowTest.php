<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\GeoService;
use App\Services\RecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private WorkSchedule $pabrik;
    private WorkSchedule $marketing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Pusat Jakarta',
            'latitude' => -6.2000000,
            'longitude' => 106.8000000,
            'radius_meter' => 100,
        ]);

        // Template jam kerja: dibuat sekali, dipakai banyak karyawan
        $this->pabrik = WorkSchedule::withDays(
            ['name' => 'Pabrik', 'late_tolerance_minutes' => 10], [1, 2, 3, 4, 5], '08:00', '17:00'
        );
        $this->marketing = WorkSchedule::withDays(
            ['name' => 'Marketing', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5, 6], '09:00', '17:00'
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(WorkSchedule $schedule, string $code = 'E001'): Employee
    {
        $company = Company::firstOrCreate(['code' => 'LCA'], ['nama' => 'PT Test']);

        return Employee::create([
            'employee_code' => $code,
            'name' => 'Karyawan '.$code,
            'company_id' => $company->id,
            'status' => 'Active',
            'branch_id' => $this->branch->id,
            'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_haversine_distance_is_about_right(): void
    {
        // 0.01 derajat bujur di lintang -6.2 ≈ 1.1 km
        $d = GeoService::distanceMeters(-6.2, 106.8, -6.2, 106.81);
        $this->assertGreaterThan(1090, $d);
        $this->assertLessThan(1120, $d);
        $this->assertSame(0, GeoService::distanceMeters(-6.2, 106.8, -6.2, 106.8));
    }

    public function test_check_in_inside_radius_on_time_is_auto_approved(): void
    {
        // Senin 08:05, masih dalam toleransi 10 menit pabrik
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:05:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);

        $a = app(AttendanceService::class)->checkIn($employee, -6.2001, 106.8001, 'photo.jpg');

        $this->assertSame(Attendance::STATUS_ON_TIME, $a->status);
        $this->assertFalse($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_AUTO, $a->approval_status);
    }

    public function test_check_in_after_tolerance_is_late(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:30:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);

        $a = app(AttendanceService::class)->checkIn($employee, -6.2001, 106.8001, 'photo.jpg');

        $this->assertSame(Attendance::STATUS_LATE, $a->status);
    }

    public function test_check_in_outside_radius_is_recorded_but_flagged_for_review(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);

        // ±1 km dari cabang, jauh di luar radius 100 m
        $a = app(AttendanceService::class)->checkIn($employee, -6.2, 106.81, 'photo.jpg');

        $this->assertTrue($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
        $this->assertStringContainsString('di luar radius', $a->approval_note);
        $this->assertNotNull($a->check_in_at, 'absen luar radius tetap tercatat');
    }

    public function test_sunday_check_in_is_flagged_for_marketing_not_for_pabrik(): void
    {
        // Minggu 2026-12-06: bukan hari kerja untuk Marketing (Sen–Sab) maupun Pabrik
        Carbon::setTestNow(Carbon::parse('2026-12-06 09:00:00', 'Asia/Jakarta'));

        $marketing = $this->employee($this->marketing, 'M001');
        $a = app(AttendanceService::class)->checkIn($marketing, -6.2, 106.8, 'photo.jpg');
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
        $this->assertStringContainsString('bukan hari kerja', $a->approval_note);
    }

    public function test_second_check_in_same_day_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);
        $service = app(AttendanceService::class);

        $service->checkIn($employee, -6.2, 106.8, 'photo.jpg');

        $this->expectException(ValidationException::class);
        $service->checkIn($employee, -6.2, 106.8, 'photo.jpg');
    }

    public function test_check_out_before_check_in_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 16:00:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);

        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkOut($employee, -6.2, 106.8, 'photo.jpg');
    }

    public function test_each_day_in_template_can_have_its_own_hours(): void
    {
        // Senin–Kamis masuk 08:00, Jumat masuk 07:00 (beda jam per hari)
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik Variasi', 'late_tolerance_minutes' => 0], [1, 2, 3, 4], '08:00', '17:00');
        $schedule->syncDays([
            1 => ['start' => '08:00', 'end' => '17:00'],
            2 => ['start' => '08:00', 'end' => '17:00'],
            3 => ['start' => '08:00', 'end' => '17:00'],
            4 => ['start' => '08:00', 'end' => '17:00'],
            5 => ['start' => '07:00', 'end' => '16:30'],
        ]);
        $employee = $this->employee($schedule, 'V001');
        $service = app(AttendanceService::class);

        // Jumat 07:10: terlambat untuk jam Jumat (07:00), padahal tepat untuk jam Senin
        Carbon::setTestNow(Carbon::parse('2026-12-04 07:10:00', 'Asia/Jakarta'));
        $friday = $service->checkIn($employee, -6.2, 106.8, 'photo.jpg');
        $this->assertSame(Attendance::STATUS_LATE, $friday->status);

        // Senin 07:10 untuk karyawan lain di template yang sama: tepat waktu (jam Senin 08:00)
        $other = $this->employee($schedule, 'V002');
        Carbon::setTestNow(Carbon::parse('2026-11-30 07:10:00', 'Asia/Jakarta'));
        $monday = $service->checkIn($other, -6.2, 106.8, 'photo.jpg');
        $this->assertSame(Attendance::STATUS_ON_TIME, $monday->status);

        $this->assertSame('Sen–Kam 08:00–17:00 · Jum 07:00–16:30', $schedule->fresh()->summary());
    }

    public function test_recap_counts_work_days_and_alpha_from_template(): void
    {
        // Hari ini 2026-12-02 (Rabu). Rekap November 2026: Sen–Jum pabrik.
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee($this->pabrik);

        // Satu absen di Senin 2 November 2026 (hari kerja)
        Attendance::create([
            'employee_id' => $employee->id,
            'branch_id' => $this->branch->id,
            'work_date' => '2026-11-02',
            'check_in_at' => Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'),
            'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $rows = app(RecapService::class)->monthlyRecap('2026-11', $this->branch->id);
        $row = collect($rows)->firstWhere('employee_code', 'E001');

        // November 2026: 21 hari Sen–Jum (1–30 Nov). Semua sudah lewat karena hari ini 2 Des.
        $this->assertSame(21, $row['work_days']);
        $this->assertSame(1, $row['present']);
        $this->assertSame(20, $row['alpha']);
    }
}
