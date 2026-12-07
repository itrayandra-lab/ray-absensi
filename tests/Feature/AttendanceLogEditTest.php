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

class AttendanceLogEditTest extends TestCase
{
    use RefreshDatabase;

    private Attendance $log;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $this->branch = Branch::create(['name' => 'Cabang A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $employee = Employee::create([
            'employee_code' => 'A001', 'name' => 'Budi Edit', 'company_id' => $company->id, 'status' => 'Active', 'work_schedule_id' => $schedule->id,
        ]);

        $this->log = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-27',
            'check_in_at' => '2026-11-27 08:30:00', 'status' => Attendance::STATUS_LATE, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => 'Admin '.$role, 'email' => $role.uniqid().'@test.id', 'password' => 'password',
            'role' => $role, 'branch_id' => $role === User::ROLE_BRANCH_ADMIN ? $this->branch->id : null,
        ]);
    }

    private function validUpdate(array $overrides = []): array
    {
        return array_merge([
            'check_in_at' => '2026-11-27T08:00',
            'check_out_at' => '2026-11-27T17:00',
            'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_APPROVED,
            'approval_note' => 'Dikoreksi',
            'edit_reason' => 'Mesin absen error',
        ], $overrides);
    }

    public function test_super_admin_can_edit_log_and_change_is_recorded(): void
    {
        $admin = $this->user(User::ROLE_SUPER_ADMIN);

        $this->actingAs($admin)->put(route('admin.logs.update', $this->log), $this->validUpdate())
            ->assertSessionHasNoErrors();

        $fresh = $this->log->fresh();
        $this->assertSame(Attendance::STATUS_ON_TIME, $fresh->status);
        $this->assertSame('2026-11-27 08:00:00', $fresh->check_in_at->format('Y-m-d H:i:s'));
        $this->assertSame($admin->id, $fresh->edited_by);
        $this->assertNotNull($fresh->edited_at);
        $this->assertSame('Mesin absen error', $fresh->edit_reason);
    }

    public function test_edit_reason_is_required(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN))
            ->put(route('admin.logs.update', $this->log), $this->validUpdate(['edit_reason' => '']))
            ->assertSessionHasErrors('edit_reason');

        $this->assertNull($this->log->fresh()->edited_by);
    }

    public function test_check_out_requires_check_in(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN))
            ->put(route('admin.logs.update', $this->log), $this->validUpdate([
                'check_in_at' => '',
                'check_out_at' => '2026-11-27T17:00',
            ]))
            ->assertSessionHasErrors('check_in_at');

        $this->assertSame('2026-11-27 08:30:00', $this->log->fresh()->check_in_at->format('Y-m-d H:i:s'));
    }

    public function test_check_out_cannot_be_before_check_in(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN))
            ->put(route('admin.logs.update', $this->log), $this->validUpdate([
                'check_in_at' => '2026-11-27T17:00',
                'check_out_at' => '2026-11-27T08:00',
            ]))
            ->assertSessionHasErrors('check_out_at');
    }

    public function test_branch_admin_cannot_open_or_submit_log_edit(): void
    {
        $branchAdmin = $this->user(User::ROLE_BRANCH_ADMIN);

        $this->actingAs($branchAdmin)->get(route('admin.logs.edit', $this->log))->assertForbidden();
        $this->actingAs($branchAdmin)->put(route('admin.logs.update', $this->log), $this->validUpdate())->assertForbidden();

        $this->assertNull($this->log->fresh()->edited_by);
    }

    public function test_super_admin_sees_edit_link_in_log_list(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN))
            ->get(route('admin.logs.index', ['from' => '2026-11-27', 'to' => '2026-11-27']))
            ->assertSee(route('admin.logs.edit', $this->log->id), false);
    }
}
