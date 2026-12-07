<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\PushNotificationService;
use App\Services\ShiftPushReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShiftPushReminderTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        // Senin 7 Des 2026, jam masuk 08:00
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Kantor', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $user = User::create(['name' => 'User', 'email' => 'e001@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);
        $this->employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Karyawan E001', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $user->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function at(string $time): void
    {
        Carbon::setTestNow(Carbon::parse("2026-12-07 {$time}", 'Asia/Jakarta'));
    }

    public function test_reminder_is_pushed_five_minutes_before_check_in(): void
    {
        $this->at('07:55:00');
        $this->mock(PushNotificationService::class, function ($mock) {
            $mock->shouldReceive('send')->once()
                ->withArgs(fn ($title, $body, $url, $userIds) => $title === 'Jam masuk 5 menit lagi' && $userIds === [$this->employee->user_id]);
        });

        $this->assertSame(1, app(ShiftPushReminderService::class)->run(now()));
    }

    public function test_reminder_is_pushed_five_minutes_after_check_in_when_not_yet_checked_in(): void
    {
        $this->at('08:05:00');
        $this->mock(PushNotificationService::class, function ($mock) {
            $mock->shouldReceive('send')->once()
                ->withArgs(fn ($title, $body, $url, $userIds) => $title === 'Anda belum absen masuk' && $userIds === [$this->employee->user_id]);
        });

        $this->assertSame(1, app(ShiftPushReminderService::class)->run(now()));
    }

    public function test_no_reminder_after_check_in_is_recorded(): void
    {
        Attendance::create([
            'employee_id' => $this->employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-07',
            'check_in_at' => Carbon::parse('2026-12-07 07:58:00', 'Asia/Jakarta'), 'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        $this->at('08:05:00');
        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldNotReceive('send'));

        $this->assertSame(0, app(ShiftPushReminderService::class)->run(now()));
    }

    public function test_same_reminder_is_not_sent_twice(): void
    {
        $this->at('07:55:00');
        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldReceive('send')->once()->andReturn(1));

        $service = app(ShiftPushReminderService::class);
        $this->assertSame(1, $service->run(now()));
        $this->assertSame(0, $service->run(now()));
    }
}
