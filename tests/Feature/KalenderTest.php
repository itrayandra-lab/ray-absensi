<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class KalenderTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledEmployee(User $user, string $code = 'K003', ?string $birthDate = null): Employee
    {
        $company = Company::firstOrCreate(['code' => 'HMR'], ['nama' => 'PT Humora']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik '.$code, 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        return Employee::create([
            'employee_code' => $code, 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
            'birth_date' => $birthDate,
        ]);
    }

    public function test_calendar_shows_attendance_status_for_the_day(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $employee = $this->enrolledEmployee($user);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $employee->branch_id, 'work_date' => '2026-12-15',
            'check_in_at' => '2026-12-15 08:01:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($user)->get(route('kalender.index', ['month' => '2026-12', 'date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Kehadiran Anda')
            ->assertSee('08:01');
    }

    public function test_calendar_is_denied_without_permission(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->enrolledEmployee($user);
        $user->syncRoles([]);
        $user->syncPermissions([]);

        $this->actingAs($user)->get(route('kalender.index'))->assertForbidden();

        $user->givePermissionTo(Permission::findOrCreate('kalender.view', 'web'));

        $this->actingAs($user)->get(route('kalender.index'))->assertOk();
    }

    public function test_birthday_of_the_selected_day_is_listed(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'name' => 'Sari Ultah']);
        $this->enrolledEmployee($user, 'K010', '1990-12-15');

        $this->actingAs($user)->get(route('kalender.index', ['month' => '2026-12', 'date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Sari Ultah');

        $this->actingAs($user)->get(route('kalender.index', ['month' => '2026-12', 'date' => '2026-12-16']))
            ->assertOk()
            ->assertSee('Tidak ada karyawan yang ulang tahun');
    }

    public function test_team_roster_lists_who_is_present_and_who_is_absent(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_HR, 'name' => 'Viewer HR']);
        $employee = $this->enrolledEmployee($viewer, 'K020');
        $viewer->update(['branch_id' => $employee->branch_id]);
        $viewer->givePermissionTo(Permission::findOrCreate('kalender.view', 'web'));
        $viewer->givePermissionTo(Permission::findOrCreate('attendance.logs.view', 'web'));

        // Hadir pada 15 Des 2026 (hari kerja)
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $employee->branch_id, 'work_date' => '2026-12-15',
            'check_in_at' => '2026-12-15 08:01:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        // Karyawan lain di cabang yang sama, tanpa absen pada hari kerja yang sudah lewat
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'name' => 'Budi Mangkir']);
        $this->enrolledEmployee($other, 'K021');

        $this->actingAs($viewer)->get(route('kalender.index', ['month' => '2026-12', 'date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Ulang Tahun')
            ->assertSee('Tidak Hadir')
            ->assertSee('Budi Mangkir');
    }

    public function test_roster_is_visible_to_any_user_with_calendar_permission(): void
    {
        // Karyawan biasa tanpa izin log absensi tetap melihat siapa yang tidak hadir
        $viewer = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'name' => 'Karyawan Biasa']);
        $this->enrolledEmployee($viewer, 'K030');
        $viewer->givePermissionTo(Permission::findOrCreate('kalender.view', 'web'));

        $other = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'name' => 'Rina Mangkir']);
        $this->enrolledEmployee($other, 'K031');

        $this->actingAs($viewer)->get(route('kalender.index', ['month' => '2026-12', 'date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Tidak Hadir')
            ->assertSee('Rina Mangkir');
    }
}
