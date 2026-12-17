<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Halaman SPL: hanya untuk user dengan spl.view, dan hanya untuk lembur yang sudah bernomor SPL. */
class SplPageTest extends TestCase
{
    use RefreshDatabase;

    private function overtime(?string $splNumber): OvertimeRequest
    {
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $user = User::create(['name' => 'User E001', 'email' => 'e001@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Karyawan E001', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $user->id,
        ]);

        return OvertimeRequest::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-10', 'start_time' => '17:00', 'end_time' => '19:00',
            'hours' => 2, 'reason' => 'Packing order', 'status' => 'approved', 'spl_number' => $splNumber,
        ]);
    }

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => Branch::first()->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_spl_pages_need_spl_view_permission(): void
    {
        $overtime = $this->overtime('SPL/202612/00001');

        $this->actingAs($this->admin(['reports.view']))->get(route('admin.spl.index'))->assertForbidden();
        $this->actingAs($this->admin(['reports.view']))->get(route('admin.spl.show', $overtime))->assertForbidden();
    }

    public function test_spl_index_and_print_page_show_number_and_hours(): void
    {
        $overtime = $this->overtime('SPL/202612/00001');
        $hr = $this->admin(['spl.view']);

        $this->actingAs($hr)->get(route('admin.spl.index'))
            ->assertOk()
            ->assertSee('SPL/202612/00001');

        $this->actingAs($hr)->get(route('admin.spl.show', $overtime))
            ->assertOk()
            ->assertSee('SPL/202612/00001')
            ->assertSee('17:00 – 19:00', false)
            ->assertSee('Karyawan E001');
    }

    public function test_spl_number_counts_per_month_and_resets_next_month(): void
    {
        $first = $this->overtime(null);
        $first->update(['status' => 'pending', 'spl_number' => null]);
        $hr = $this->admin(['overtime.review']);
        $second = OvertimeRequest::create([
            'employee_id' => $first->employee_id, 'work_date' => '2026-12-11', 'start_time' => '17:00', 'end_time' => '18:00',
            'hours' => 1, 'reason' => 'Lembur', 'status' => 'pending',
        ]);
        $nextMonth = OvertimeRequest::create([
            'employee_id' => $first->employee_id, 'work_date' => '2027-01-05', 'start_time' => '17:00', 'end_time' => '18:00',
            'hours' => 1, 'reason' => 'Lembur', 'status' => 'pending',
        ]);

        $service = app(\App\Services\SubmissionService::class);
        $this->travelTo('2026-12-16');
        $service->decide('overtime', $first, $hr, 'approved', null);
        $service->decide('overtime', $second, $hr, 'approved', null);
        $this->travelTo('2027-01-05');
        $service->decide('overtime', $nextMonth, $hr, 'approved', null);

        $this->assertSame('01/SPL/XII/2026', $first->fresh()->spl_number);
        $this->assertSame('02/SPL/XII/2026', $second->fresh()->spl_number);
        $this->assertSame('01/SPL/I/2027', $nextMonth->fresh()->spl_number);
    }

    public function test_overtime_without_spl_number_is_not_found(): void
    {
        $overtime = $this->overtime(null);

        $this->actingAs($this->admin(['spl.view']))->get(route('admin.spl.show', $overtime))
            ->assertNotFound();
    }
}
