<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private Branch $branchA;
    private Branch $branchB;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->companyA = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->companyB = Company::create(['code' => 'BBB', 'nama' => 'PT B']);
        $this->branchA = Branch::create(['name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->branchB = Branch::create(['name' => 'Kantor B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    private function user(string $role, ?Branch $branch = null, string $email = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $email ?? $role.'-'.uniqid().'@x.test',
            'branch_id' => $branch?->id,
            'password' => Hash::make('password'),
        ]);
    }

    /** Karyawan dengan cabang utama (default cabang A) dan boleh absen di cabang itu. */
    private function employee(string $code, Company $company, ?Branch $branch = null): Employee
    {
        $home = $branch ?? $this->branchA;
        $employee = Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $home->id, 'work_schedule_id' => $this->schedule->id,
        ]);
        $employee->permittedBranches()->attach($home->id);

        return $employee;
    }

    // ---- Permission per role ----

    public function test_roles_are_seeded_and_assigned_from_legacy_column(): void
    {
        $this->assertTrue(Role::where('name', 'super_admin')->exists());
        $this->assertTrue(Role::where('name', 'hr')->exists());

        $admin = $this->user(User::ROLE_SUPER_ADMIN);
        $this->assertTrue($admin->hasRole('super_admin'));
        $this->assertTrue($admin->can('users.manage'));
    }

    public function test_hr_can_open_reports_but_not_system_settings(): void
    {
        $hr = $this->user(User::ROLE_HR);

        $this->actingAs($hr)->get(route('admin.reports.index'))->assertOk();
        $this->actingAs($hr)->get(route('admin.branches.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_branch_admin_cannot_manage_master_data_or_users(): void
    {
        $adm = $this->user(User::ROLE_BRANCH_ADMIN, $this->branchA);

        $this->actingAs($adm)->get(route('admin.attendances.index'))->assertOk();
        $this->actingAs($adm)->get(route('admin.companies.index'))->assertForbidden();
        $this->actingAs($adm)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_employee_cannot_open_admin_area(): void
    {
        $employee = $this->user(User::ROLE_EMPLOYEE);

        $this->actingAs($employee)->get(route('admin.pengajuan.index'))->assertForbidden();
    }

    public function test_branch_scope_is_limited_for_branch_admin_but_not_for_hr(): void
    {
        $this->employee('E-A', $this->companyA, $this->branchA);
        $this->employee('E-B', $this->companyB, $this->branchB);
        $adm = $this->user(User::ROLE_BRANCH_ADMIN, $this->branchA);
        $hr = $this->user(User::ROLE_HR);

        // Admin cabang hanya melihat karyawan di cabangnya
        $this->actingAs($adm)->get(route('admin.employees.index'))->assertSee('E-A')->assertDontSee('E-B');
        // HR punya akses semua cabang
        $this->actingAs($hr)->get(route('admin.employees.index'))->assertSee('E-A')->assertSee('E-B');
    }

    // ---- Persetujuan massal dan keputusan ganda ----

    public function test_bulk_approve_corrections_processes_pending_and_skips_decided(): void
    {
        $hr = $this->user(User::ROLE_HR);
        $e1 = $this->employee('E1', $this->companyA);
        $e2 = $this->employee('E2', $this->companyA);
        $c1 = AttendanceCorrection::create(['employee_id' => $e1->id, 'work_date' => '2026-11-25', 'type' => 'check_in', 'claimed_check_in' => '08:05', 'reason' => 'lupa']);
        $c2 = AttendanceCorrection::create(['employee_id' => $e2->id, 'work_date' => '2026-11-25', 'type' => 'check_in', 'claimed_check_in' => '08:10', 'reason' => 'lupa', 'status' => 'rejected']);

        $response = $this->actingAs($hr)->post(route('admin.pengajuan.bulk-decide'), [
            'type' => 'correction', 'ids' => [$c1->id, $c2->id], 'decision' => 'approved',
        ]);

        $response->assertSessionHas('status');
        $this->assertSame('approved', $c1->fresh()->status);
        $this->assertSame('rejected', $c2->fresh()->status); // sudah diputuskan, tidak ditimpa
    }

    public function test_bulk_decide_respects_branch_scope(): void
    {
        $adm = $this->user(User::ROLE_BRANCH_ADMIN, $this->branchA);
        $inside = $this->employee('IN', $this->companyA, $this->branchA);
        $outside = $this->employee('OUT', $this->companyB, $this->branchB);
        $c1 = AttendanceCorrection::create(['employee_id' => $inside->id, 'work_date' => '2026-11-25', 'type' => 'check_in', 'claimed_check_in' => '08:05', 'reason' => 'x']);
        $c2 = AttendanceCorrection::create(['employee_id' => $outside->id, 'work_date' => '2026-11-25', 'type' => 'check_in', 'claimed_check_in' => '08:05', 'reason' => 'x']);

        $this->actingAs($adm)->post(route('admin.pengajuan.bulk-decide'), [
            'type' => 'correction', 'ids' => [$c1->id, $c2->id], 'decision' => 'rejected', 'note' => 'tidak sesuai',
        ]);

        $this->assertSame('rejected', $c1->fresh()->status);
        $this->assertSame('pending', $c2->fresh()->status);
    }

    public function test_single_decision_cannot_be_changed_after_it_is_made(): void
    {
        $hr = $this->user(User::ROLE_HR);
        $e = $this->employee('E3', $this->companyA, $this->branchA);
        $c = AttendanceCorrection::create(['employee_id' => $e->id, 'work_date' => '2026-11-24', 'type' => 'check_in', 'claimed_check_in' => '08:05', 'reason' => 'x']);

        $this->actingAs($hr)->post(route('admin.pengajuan.decide', ['correction', $c->id]), ['decision' => 'approved']);
        $this->actingAs($hr)->post(route('admin.pengajuan.decide', ['correction', $c->id]), ['decision' => 'rejected', 'note' => 'ubah']);

        $this->assertSame('approved', $c->fresh()->status);
        $this->assertSame(1, Attendance::count());
    }

    public function test_correction_approval_uses_employee_home_branch(): void
    {
        // Cabang absen hasil persetujuan diambil dari cabang utama karyawan
        $e = $this->employee('E4', $this->companyA, $this->branchA);
        $c = AttendanceCorrection::create(['employee_id' => $e->id, 'work_date' => '2026-11-23', 'type' => 'check_in', 'claimed_check_in' => '08:05', 'reason' => 'x']);
        $hr = $this->user(User::ROLE_HR);

        $this->actingAs($hr)->post(route('admin.pengajuan.decide', ['correction', $c->id]), ['decision' => 'approved']);

        $attendance = Attendance::where('employee_id', $e->id)->firstOrFail();
        $this->assertSame($this->branchA->id, $attendance->branch_id);
    }

    public function test_branch_admin_cannot_create_employee_for_company_outside_branch(): void
    {
        $adm = $this->user(User::ROLE_BRANCH_ADMIN, $this->branchA);
        $payload = ['employee_code' => 'NEW1', 'name' => 'Baru', 'status' => 'Active', 'work_schedule_id' => $this->schedule->id, 'company_id' => $this->companyA->id];

        // Cabang absen karyawan tidak termasuk cabang admin: ditolak
        $this->actingAs($adm)->post(route('admin.employees.store'), array_merge($payload, ['branch_id' => $this->branchB->id]))
            ->assertForbidden();
        $this->assertFalse(Employee::where('employee_code', 'NEW1')->exists());

        $this->actingAs($adm)->post(route('admin.employees.store'), array_merge($payload, ['employee_code' => 'NEW2', 'branch_id' => $this->branchA->id]))
            ->assertRedirect(route('admin.employees.index'));
        $this->assertTrue(Employee::where('employee_code', 'NEW2')->exists());
    }

    public function test_bulk_attendance_review_only_touches_pending_in_scope(): void
    {
        $adm = $this->user(User::ROLE_BRANCH_ADMIN, $this->branchA);
        $inside = $this->employee('IN2', $this->companyA, $this->branchA);
        $outside = $this->employee('OUT2', $this->companyB, $this->branchB);

        $pendingIn = Attendance::create(['employee_id' => $inside->id, 'branch_id' => $this->branchA->id, 'work_date' => '2026-11-20', 'check_in_at' => now(), 'status' => 'on_time', 'approval_status' => 'pending']);
        $pendingOut = Attendance::create(['employee_id' => $outside->id, 'branch_id' => $this->branchB->id, 'work_date' => '2026-11-20', 'check_in_at' => now(), 'status' => 'on_time', 'approval_status' => 'pending']);

        $this->actingAs($adm)->post(route('admin.attendances.bulk-review'), [
            'ids' => [$pendingIn->id, $pendingOut->id], 'decision' => 'approved',
        ]);

        $this->assertSame('approved', $pendingIn->fresh()->approval_status);
        $this->assertSame('pending', $pendingOut->fresh()->approval_status);
    }

    // ---- Atur ulang akses user ----

    public function test_hr_can_reassign_role_branch_and_reset_password(): void
    {
        $hr = $this->user(User::ROLE_HR);
        $target = $this->user(User::ROLE_EMPLOYEE, null, 'lupa@x.test');

        $this->actingAs($hr)->put(route('admin.users.update', $target), [
            'roles' => ['branch_admin'],
            'branch_id' => $this->branchA->id,
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertTrue($target->hasRole('branch_admin'));
        $this->assertFalse($target->hasRole('employee'));
        $this->assertSame($this->branchA->id, $target->branch_id);
        $this->assertTrue(Hash::check('passwordbaru', $target->password));
    }

    public function test_user_cannot_change_own_roles(): void
    {
        $hr = $this->user(User::ROLE_HR);

        $this->actingAs($hr)->put(route('admin.users.update', $hr), ['roles' => []]);

        $this->assertTrue($hr->fresh()->hasRole('hr'));
    }

    public function test_hr_cannot_touch_super_admin_account(): void
    {
        $hr = $this->user(User::ROLE_HR);
        $super = $this->user(User::ROLE_SUPER_ADMIN);

        $this->actingAs($hr)->get(route('admin.users.edit', $super))->assertForbidden();
        $this->actingAs($hr)->put(route('admin.users.update', $super), ['roles' => ['employee']])->assertForbidden();
        $this->assertTrue($super->fresh()->hasRole('super_admin'));
    }

    public function test_hr_cannot_grant_super_admin_role(): void
    {
        $hr = $this->user(User::ROLE_HR);
        $target = $this->user(User::ROLE_EMPLOYEE);

        $this->actingAs($hr)->put(route('admin.users.update', $target), ['roles' => ['super_admin']])
            ->assertSessionHasErrors('roles.0');
        $this->assertFalse($target->fresh()->hasRole('super_admin'));
    }

    // ---- Role & permission ----

    public function test_super_admin_can_create_role_with_selected_permissions(): void
    {
        $super = $this->user(User::ROLE_SUPER_ADMIN);

        $this->actingAs($super)->post(route('admin.roles.store'), [
            'name' => 'supervisor_cabang',
            'permissions' => ['attendance.review', 'submissions.review'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'supervisor_cabang')->firstOrFail();
        $this->assertEqualsCanonicalizing(['attendance.review', 'submissions.review'], $role->permissions->pluck('name')->all());
    }

    public function test_super_admin_role_cannot_be_edited(): void
    {
        $super = $this->user(User::ROLE_SUPER_ADMIN);
        $role = Role::where('name', 'super_admin')->firstOrFail();

        $this->actingAs($super)->put(route('admin.roles.update', $role), ['permissions' => []]);

        $this->assertSame(count(\App\Support\AccessCatalog::permissions()), $role->fresh()->permissions->count());
    }

    public function test_user_cannot_remove_roles_manage_from_own_role(): void
    {
        $super = $this->user(User::ROLE_SUPER_ADMIN);
        $role = Role::create(['name' => 'pengelola', 'guard_name' => 'web']);
        $role->givePermissionTo(['roles.manage', 'admin.access']);
        $super->assignRole('pengelola');

        $this->actingAs($super)->put(route('admin.roles.update', $role), ['permissions' => ['admin.access']])
            ->assertSessionHas('error');
        $this->assertTrue($role->fresh()->hasPermissionTo('roles.manage'));
    }
}
