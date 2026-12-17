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
use Tests\TestCase;

class SubmissionCorrectionDetailTest extends TestCase
{
    use RefreshDatabase;

    private function employeeWithUser(string $code): array
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $company = Company::firstOrCreate(['code' => 'HMR'], ['nama' => 'PT Humora']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik '.$code, 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $employee = Employee::create([
            'employee_code' => $code, 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);

        return [$user, $employee, $branch];
    }

    public function test_detail_button_opens_correction_with_claimed_and_recorded_times(): void
    {
        [$user, $employee, $branch] = $this->employeeWithUser('K003');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => '2026-11-25',
            'check_in_at' => '2026-11-25 08:44:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-25', 'type' => 'check_out',
            'claimed_check_out' => '17:30', 'reason' => 'Lupa absen pulang',
        ]);

        $this->actingAs($user)->get(route('pengajuan.index', ['jenis' => 'koreksi']))
            ->assertOk()
            ->assertSee(route('pengajuan.correction.show', $correction), false);

        $this->actingAs($user)->get(route('pengajuan.correction.show', $correction))
            ->assertOk()
            ->assertSee('Lupa absen pulang')
            ->assertSee('17:30')
            ->assertSee('08:44');
    }

    public function test_other_employee_cannot_open_correction_detail(): void
    {
        [, $owner] = $this->employeeWithUser('K004');
        $correction = AttendanceCorrection::create([
            'employee_id' => $owner->id, 'work_date' => '2026-11-25', 'type' => 'check_in',
            'claimed_check_in' => '08:05', 'reason' => 'rahasia',
        ]);
        [$other] = $this->employeeWithUser('K005');

        $this->actingAs($other)->get(route('pengajuan.correction.show', $correction))->assertNotFound();
    }
}
