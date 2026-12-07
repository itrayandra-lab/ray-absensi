<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\MissingCheckoutEscalationNotification;
use App\Services\AttendanceReminderService;
use App\Services\LeaveBalanceService;
use App\Services\RecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Lembur, saldo cuti, eskalasi H+2, dan tren kepatuhan. */
class PrdBatchTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private WorkSchedule $schedule;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(string $code = 'E001'): Employee
    {
        $user = User::create(['name' => 'User '.$code, 'email' => $code.'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);

        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id, 'user_id' => $user->id,
        ]);
    }

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    // --- Lembur ---

    public function test_overtime_is_saved_with_hours_and_pending_status(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee->user)->post(route('pengajuan.overtime'), [
            'work_date' => '2026-12-03', 'start_time' => '17:00', 'end_time' => '19:30', 'reason' => 'Tutup laporan produksi',
        ])->assertSessionHasNoErrors();

        $overtime = OvertimeRequest::first();
        $this->assertSame('pending', $overtime->status);
        $this->assertSame('2.50', (string) $overtime->hours);
    }

    public function test_overtime_end_before_start_is_rejected(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee->user)->post(route('pengajuan.overtime'), [
            'work_date' => '2026-12-03', 'start_time' => '19:00', 'end_time' => '17:00', 'reason' => 'Salah jam',
        ])->assertSessionHasErrors('end_time');

        $this->assertSame(0, OvertimeRequest::count());
    }

    public function test_overtime_has_no_daily_hour_limit(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee->user)->post(route('pengajuan.overtime'), [
            'work_date' => '2026-12-03', 'start_time' => '17:00', 'end_time' => '22:00', 'reason' => 'Audit akhir tahun',
        ])->assertSessionHasNoErrors();

        $this->assertSame('5.00', (string) OvertimeRequest::first()->hours);
    }

    public function test_overtime_can_only_be_decided_by_overtime_reviewers(): void
    {
        $employee = $this->employee();
        $overtime = OvertimeRequest::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-02', 'start_time' => '17:00', 'end_time' => '19:00',
            'hours' => 2, 'reason' => 'Lembur', 'status' => 'pending',
        ]);

        // Peninjau pengajuan biasa tidak boleh menyetujui lembur
        $this->actingAs($this->admin(['submissions.review', 'data.all_branches']))
            ->post(route('admin.pengajuan.decide', ['type' => 'overtime', 'id' => $overtime->id]), ['decision' => 'approved'])
            ->assertForbidden();
        $this->assertSame('pending', $overtime->fresh()->status);

        // Peninjau lembur boleh, dan tidak melihat tab koreksi
        $reviewer = $this->admin(['overtime.review', 'data.all_branches']);
        $this->actingAs($reviewer)->get(route('admin.pengajuan.index'))
            ->assertOk()
            ->assertSee('Lembur')
            ->assertDontSee('Koreksi absen');
        $this->actingAs($reviewer)->post(route('admin.pengajuan.decide', ['type' => 'overtime', 'id' => $overtime->id]), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $overtime->fresh()->status);
    }

    public function test_approved_overtime_appears_in_monthly_recap(): void
    {
        $employee = $this->employee();
        $overtime = OvertimeRequest::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-02', 'start_time' => '17:00', 'end_time' => '19:00',
            'hours' => 2, 'reason' => 'Lembur', 'status' => 'pending',
        ]);
        $admin = $this->admin(['overtime.review', 'data.all_branches']);

        $this->actingAs($admin)->post(route('admin.pengajuan.decide', ['type' => 'overtime', 'id' => $overtime->id]), [
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $row = collect(app(RecapService::class)->monthlyRecap('2026-12'))->firstWhere('employee_code', 'E001');
        $this->assertSame(2.0, $row['overtime_hours']);
    }

    // --- Saldo cuti ---

    public function test_cuti_cannot_exceed_remaining_balance(): void
    {
        config(['attendance.leave_quota_days' => 3]);
        $employee = $this->employee();

        // 5 hari kerja (Senin–Jumat) melebihi saldo 3
        $this->actingAs($employee->user)->post(route('pengajuan.leave'), [
            'type' => 'cuti', 'start_date' => '2026-12-07', 'end_date' => '2026-12-11',
        ])->assertSessionHasErrors('end_date');
        $this->assertSame(0, LeaveRequest::count());

        // 2 hari kerja masih dalam saldo
        $this->actingAs($employee->user)->post(route('pengajuan.leave'), [
            'type' => 'cuti', 'start_date' => '2026-12-07', 'end_date' => '2026-12-08',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, app(LeaveBalanceService::class)->remaining($employee, 2026));
    }

    public function test_sakit_and_izin_do_not_reduce_leave_balance(): void
    {
        config(['attendance.leave_quota_days' => 3]);
        $employee = $this->employee();

        $this->actingAs($employee->user)->post(route('pengajuan.leave'), [
            'type' => 'sakit', 'start_date' => '2026-12-07', 'end_date' => '2026-12-11',
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, app(LeaveBalanceService::class)->remaining($employee, 2026));
    }

    public function test_weekends_and_holidays_are_not_counted_as_cuti_days(): void
    {
        $employee = $this->employee();

        // 7–13 Des 2026 = Senin sampai Minggu. Sabtu dan Minggu tidak dihitung (jadwal Senin–Jumat), jadi 5 hari.
        $this->assertSame(5, app(LeaveBalanceService::class)->countDays($employee, Carbon::parse('2026-12-07'), Carbon::parse('2026-12-13')));

        // Hari libur nasional di hari kerja juga tidak dihitung
        \App\Models\Holiday::create(['date' => '2026-12-09', 'name' => 'Libur', 'branch_id' => null]);
        $this->assertSame(4, app(LeaveBalanceService::class)->countDays($employee, Carbon::parse('2026-12-07'), Carbon::parse('2026-12-13')));
    }

    // --- Eskalasi H+2 ---

    public function test_missing_checkout_older_than_two_days_is_escalated_to_admin(): void
    {
        // Tanpa Notification::fake: notifikasi harus tersimpan di database agar pengecekan duplikat bekerja
        $employee = $this->employee();
        $admin = $this->admin(['attendance.review', 'data.all_branches']);

        // 1 Des: sudah 3 hari (eskalasi). 3 Des: baru 1 hari (belum).
        foreach (['2026-12-01', '2026-12-03'] as $date) {
            Attendance::create([
                'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => $date,
                'check_in_at' => $date.' 08:00:00', 'flag_missing_checkout' => true,
                'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_PENDING,
            ]);
        }

        $this->assertSame(1, app(AttendanceReminderService::class)->escalateMissingCheckouts(now()));
        $notification = $admin->notifications()->first();
        $this->assertSame(MissingCheckoutEscalationNotification::class, $notification->type);
        $this->assertStringContainsString('1 absen belum lengkap', $notification->data['title']);

        // Dijalankan ulang di hari yang sama tidak menggandakan
        $this->assertSame(0, app(AttendanceReminderService::class)->escalateMissingCheckouts(now()));
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_session_lasts_365_days(): void
    {
        $this->assertSame(365 * 24 * 60, (int) config('session.lifetime'));
    }
}
