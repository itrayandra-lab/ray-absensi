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

class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_render_for_each_role(): void
    {
        $c = Company::create(['code' => 'A', 'nama' => 'PT A']);
        $b = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $b->companies()->sync([$c->id]);
        $s = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $emp = Employee::create(['employee_code' => 'E1', 'name' => 'Budi', 'company_id' => $c->id, 'status' => 'Active', 'branch_id' => $b->id, 'work_schedule_id' => $s->id]);
        $eu = User::create(['name' => 'Budi Santoso', 'email' => 'e@t.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $b->id]);
        $emp->update(['user_id' => $eu->id]);
        Attendance::create(['employee_id' => $emp->id, 'branch_id' => $b->id, 'work_date' => now()->toDateString(), 'check_in_at' => now(), 'status' => 'late', 'approval_status' => 'pending', 'approval_note' => 'x']);

        $super = User::create(['name' => 'Super Admin', 'email' => 's@t.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN]);
        $branchAdmin = User::create(['name' => 'Admin Cabang', 'email' => 'b@t.id', 'password' => 'password', 'role' => User::ROLE_BRANCH_ADMIN, 'branch_id' => $b->id]);
        $orphan = User::create(['name' => 'Orphan', 'email' => 'o@t.id', 'password' => 'password', 'role' => User::ROLE_BRANCH_ADMIN]);

        foreach (['dashboard', 'absen.show', 'pengajuan.index', 'profile.edit'] as $r) {
            $this->actingAs($eu)->get(route($r))->assertOk();
        }
        $admin = ['dashboard', 'admin.attendances.index', 'admin.pengajuan.index', 'admin.reports.index', 'admin.employees.index', 'admin.employees.create'];
        foreach ($admin as $r) {
            $this->actingAs($branchAdmin)->get(route($r))->assertOk();
        }
        $all = array_merge($admin, ['admin.branches.index', 'admin.branches.create', 'admin.work-schedules.index', 'admin.work-schedules.create', 'admin.holidays.index',
            'admin.companies.index', 'admin.companies.create', 'admin.divisions.index', 'admin.divisions.create',
            'admin.positions.index', 'admin.positions.create']);
        foreach ($all as $r) {
            $this->actingAs($super)->get(route($r))->assertOk();
        }
        $this->actingAs($super)->get(route('dashboard'))->assertSee('Perlu tindakan')->assertSee('Persetujuan');
        $this->actingAs($orphan)->get(route('admin.attendances.index'))->assertForbidden();
    }
}
