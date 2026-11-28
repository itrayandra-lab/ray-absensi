<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceLogReviewTest extends TestCase
{
    use RefreshDatabase;

    private Attendance $pending;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $this->branch = Branch::create(['name' => 'Cabang A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->branch->companies()->sync([$company->id]);
        $employee = Employee::create([
            'employee_code' => 'A001', 'name' => 'Budi Review', 'company_id' => $company->id, 'status' => 'Active', 'work_schedule_id' => $schedule->id,
        ]);

        $this->pending = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-27',
            'check_in_at' => '2026-11-27 08:00:00', 'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_PENDING, 'approval_note' => 'Di luar radius',
        ]);
    }

    public function test_pending_entry_shows_approve_button_in_log_list(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'password' => 'password', 'role' => User::ROLE_BRANCH_ADMIN, 'branch_id' => $this->branch->id]);

        $this->actingAs($admin)->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']))
            ->assertOk()
            ->assertSee('Approve')
            ->assertSee(route('admin.attendances.review', $this->pending), false);
    }

    public function test_approve_from_log_list_updates_status(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin2@test.id', 'password' => 'password', 'role' => User::ROLE_BRANCH_ADMIN, 'branch_id' => $this->branch->id]);

        $this->actingAs($admin)
            ->from(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']))
            ->post(route('admin.attendances.review', $this->pending), ['decision' => 'approved'])
            ->assertRedirect(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']));

        $this->assertSame(Attendance::APPROVAL_APPROVED, $this->pending->fresh()->approval_status);
    }
}
