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

class AttendanceLogTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private Employee $empA;
    private Employee $empB;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $this->branchA = Branch::create(['name' => 'Cabang A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->branchA->companies()->sync([$company->id]);

        $this->empA = Employee::create([
            'employee_code' => 'A001', 'name' => 'Budi Log', 'company_id' => $company->id, 'status' => 'Active', 'work_schedule_id' => $schedule->id,
        ]);
        $this->empB = Employee::create([
            'employee_code' => 'B001', 'name' => 'Sari Lain', 'company_id' => $company->id, 'status' => 'Active', 'work_schedule_id' => $schedule->id,
        ]);

        Attendance::create([
            'employee_id' => $this->empA->id, 'branch_id' => $this->branchA->id, 'work_date' => '2026-11-27',
            'check_in_at' => '2026-11-27 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $this->empB->id, 'branch_id' => $this->branchB->id, 'work_date' => '2026-11-27',
            'check_in_at' => '2026-11-27 08:30:00', 'status' => Attendance::STATUS_LATE, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
    }

    private function admin(string $role, ?int $branchId = null): User
    {
        return User::create([
            'name' => 'Admin '.$role, 'email' => $role.uniqid().'@test.id', 'password' => 'password',
            'role' => $role, 'branch_id' => $branchId,
        ]);
    }

    public function test_super_admin_sees_logs_of_all_branches_in_date_range(): void
    {
        $this->actingAs($this->admin(User::ROLE_SUPER_ADMIN))
            ->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']))
            ->assertOk()
            ->assertSee('Budi Log')
            ->assertSee('Sari Lain');
    }

    public function test_branch_filter_limits_logs_to_selected_branch(): void
    {
        $this->actingAs($this->admin(User::ROLE_SUPER_ADMIN))
            ->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27', 'branch_id' => $this->branchA->id]))
            ->assertSee('Budi Log')
            ->assertDontSee('Sari Lain');
    }

    public function test_branch_admin_only_sees_logs_of_own_branch(): void
    {
        $this->actingAs($this->admin(User::ROLE_BRANCH_ADMIN, $this->branchB->id))
            ->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']))
            ->assertOk()
            ->assertSee('Sari Lain')
            ->assertDontSee('Budi Log');
    }

    public function test_status_filter_shows_only_late_entries(): void
    {
        $this->actingAs($this->admin(User::ROLE_SUPER_ADMIN))
            ->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27', 'status' => 'late']))
            ->assertSee('Sari Lain')
            ->assertDontSee('Budi Log');
    }
}
