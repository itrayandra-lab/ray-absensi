<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLock;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\MissingPunchNotification;
use App\Services\AttendanceReminderService;
use App\Services\AttendanceService;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Kunci absensi per cut-off, pengingat absen bolong, dan tombol ajukan koreksi. */
class AttendanceLockAndReminderTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Karyawan yang sudah punya akun login, siap dipakai untuk pengingat dan riwayat. */
    private function employee(string $code = 'E001'): Employee
    {
        $user = User::create(['name' => 'User '.$code, 'email' => $code.'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);

        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id, 'user_id' => $user->id,
        ]);
    }

    /**
     * Admin dengan permission yang diberikan secara eksplisit. Role `employee` dipakai karena
     * role super_admin otomatis mendapat semua permission saat user dibuat.
     */
    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    // --- Kunci absensi ---

    public function test_locked_date_blocks_check_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        AttendanceLock::create(['locked_through' => '2026-12-04']);

        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkIn($this->employee(), -6.2, 106.8, 'photo.jpg');
    }

    public function test_lock_before_today_does_not_block_check_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        AttendanceLock::create(['locked_through' => '2026-11-25']);

        $attendance = app(AttendanceService::class)->checkIn($this->employee(), -6.2, 106.8, 'photo.jpg');

        $this->assertNotNull($attendance->check_in_at);
    }

    public function test_correction_on_locked_date_is_blocked_unless_submitted_before_lock(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        $before = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-27', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);

        // Kunci dibuat setelah pengajuan pertama masuk
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        AttendanceLock::create(['locked_through' => '2026-11-30']);
        Carbon::setTestNow(Carbon::parse('2026-12-04 09:00:00', 'Asia/Jakarta'));

        $after = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-27', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa lagi', 'status' => 'pending',
        ]);
        $reviewer = $this->admin(['submissions.review']);

        // Pengajuan lama tetap boleh diproses, pengajuan baru ditolak
        $this->assertTrue(AttendanceLock::blocks(Carbon::parse('2026-11-27'), $after->created_at));
        app(SubmissionService::class)->decide('correction', $before, $reviewer, 'approved', null);
        $this->assertSame(AttendanceCorrection::STATUS_APPROVED, $before->fresh()->status);

        $this->expectException(ValidationException::class);
        app(SubmissionService::class)->decide('correction', $after, $reviewer, 'approved', null);
    }

    public function test_lock_can_only_be_extended_forward(): void
    {
        AttendanceLock::create(['locked_through' => '2026-11-25']);
        $admin = $this->admin(['attendance.lock']);
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));

        $this->actingAs($admin)->post(route('admin.locks.store'), ['locked_through' => '2026-11-20'])
            ->assertSessionHasErrors('locked_through');

        $this->actingAs($admin)->post(route('admin.locks.store'), ['locked_through' => '2026-11-30'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-11-30', AttendanceLock::latest()->locked_through->toDateString());
    }

    public function test_user_without_lock_permission_cannot_lock(): void
    {
        $admin = $this->admin([]);

        $this->actingAs($admin)->get(route('admin.locks.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.locks.store'), ['locked_through' => '2026-11-25']);

        $this->assertNull(AttendanceLock::latest());
    }

    // --- Pengingat karyawan (H+1) ---

    public function test_employee_missing_check_out_gets_reminder_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $service = app(AttendanceReminderService::class);
        $this->assertSame(1, $service->remindEmployees(now()));
        $this->assertSame(0, $service->remindEmployees(now())); // dijalankan ulang tidak menggandakan

        $notification = $employee->user->notifications()->first();
        $this->assertSame('Absen 03 Des belum lengkap', $notification->data['title']);
        $this->assertStringContainsString('tipe=check_out', $notification->data['url'] ?? '');
    }

    public function test_employee_with_complete_punches_or_on_national_holiday_gets_no_reminder(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        $complete = $this->employee('E001');
        Attendance::create([
            'employee_id' => $complete->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:00:00', 'check_out_at' => '2026-12-03 17:00:00',
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        // Hari libur nasional: karyawan tanpa absen pun tidak diingatkan
        $this->employee('E002');
        Holiday::create(['date' => '2026-12-03', 'name' => 'Libur', 'branch_id' => null]);

        $this->assertSame(0, app(AttendanceReminderService::class)->remindEmployees(now()));
    }

    public function test_employee_without_any_clock_in_gets_reminder(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();

        $this->assertSame(1, app(AttendanceReminderService::class)->remindEmployees(now()));
        $this->assertStringContainsString(
            'masuk',
            $employee->user->notifications()->first()->data['body']
        );
    }

    // --- Pengingat admin (sebelum cut-off) ---

    public function test_admin_reminder_only_inside_window_before_cutoff(): void
    {
        $employee = $this->employee();
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-10',
            'check_in_at' => '2026-12-10 08:00:00', 'flag_missing_checkout' => true,
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_PENDING,
        ]);
        $admin = $this->admin(['attendance.review', 'data.all_branches']);

        // Cut-off 25, hari ini 20 Des: masih lebih dari 3 hari, belum diingatkan
        Carbon::setTestNow(Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'));
        $this->assertSame(0, app(AttendanceReminderService::class)->remindAdmins(now()));

        // 22 Des (H-3): diingatkan
        Carbon::setTestNow(Carbon::parse('2026-12-22 08:00:00', 'Asia/Jakarta'));
        $this->assertSame(1, app(AttendanceReminderService::class)->remindAdmins(now()));

        $notification = $admin->notifications()->first();
        $this->assertStringContainsString('3 hari', $notification->data['title']);
    }

    public function test_cutoff_dates_follow_payroll_period(): void
    {
        $this->assertSame('2026-11-25', AttendanceReminderService::lastCutoff(Carbon::parse('2026-12-04'))->toDateString());
        $this->assertSame('2026-12-25', AttendanceReminderService::nextCutoff(Carbon::parse('2026-12-04'))->toDateString());
        $this->assertSame('2026-12-25', AttendanceReminderService::lastCutoff(Carbon::parse('2026-12-25'))->toDateString());
        $this->assertSame('2027-01-25', AttendanceReminderService::nextCutoff(Carbon::parse('2026-12-26'))->toDateString());
    }

    // --- Tombol ajukan koreksi dan notifikasi ---

    public function test_history_offers_correction_for_incomplete_past_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($employee->user)->get(route('riwayat.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('tanggal=2026-12-03&amp;tipe=check_out', false);

        AttendanceLock::create(['locked_through' => '2026-12-03']);

        $this->actingAs($employee->user)->get(route('riwayat.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('tanggal=2026-12-03&amp;tipe=check_out', false);
    }

    public function test_history_marks_days_that_already_have_a_pending_correction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        \App\Models\AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-03', 'type' => 'check_out', 'claimed_check_out' => '17:00',
            'reason' => 'Lupa', 'status' => 'pending',
        ]);

        $this->actingAs($employee->user)->get(route('riwayat.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Menunggu persetujuan')
            ->assertDontSee('tanggal=2026-12-03&amp;tipe=check_out', false);
    }

    public function test_pengajuan_form_is_prefilled_from_query(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee->user)->get(route('pengajuan.index', ['jenis' => 'koreksi', 'tanggal' => '2026-12-03', 'tipe' => 'check_out']))
            ->assertOk()
            ->assertSee('value="2026-12-03"', false)
            ->assertSee('x-data="{ t: \'check_out\' }"', false);
    }

    public function test_home_labels_submission_result_notifications_as_view_submission(): void
    {
        $employee = $this->employee();
        $employee->user->notify(new \App\Notifications\SubmissionDecidedNotification('trip', 99, true, null));
        $employee->user->notify(new MissingPunchNotification('k2', Carbon::parse('2026-12-03'), ['masuk']));

        $this->actingAs($employee->user)->get(route('home'))
            ->assertOk()
            ->assertSee('Pengajuan dinas luar kota disetujui')
            ->assertSee('Lihat pengajuan')
            ->assertSee('Buat pengajuan absen');
    }

    public function test_reading_notification_marks_it_read_and_opens_link(): void
    {
        $employee = $this->employee();
        $employee->user->notify(new MissingPunchNotification('k1', Carbon::parse('2026-12-03'), ['pulang']));
        $notification = $employee->user->notifications()->first();

        $this->actingAs($employee->user)->post(route('notifikasi.read', $notification->id))
            ->assertRedirect($notification->data['url']);

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
