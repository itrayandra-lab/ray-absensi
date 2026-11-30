<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceNearestBranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_out_of_radius_checkin_is_recorded_at_nearest_allowed_branch(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $company = Company::create(['code' => 'LCA', 'nama' => 'PT Lunaray']);
        // Nama "Apotek" urut pertama, tetapi lokasinya jauh. Cabang yang benar-benar dekat bernama "Zeta".
        $far = Branch::create(['name' => 'Apotek', 'latitude' => -6.887, 'longitude' => 107.596, 'radius_meter' => 100]);
        $near = Branch::create(['name' => 'Zeta', 'latitude' => -6.9534, 'longitude' => 107.5351, 'radius_meter' => 100]);
        $far->companies()->attach($company->id);
        $near->companies()->attach($company->id);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $employee = Employee::create([
            'employee_code' => 'T1', 'name' => 'Taufan', 'company_id' => $company->id, 'status' => 'Active',
            'work_schedule_id' => $schedule->id,
        ]);

        // Sekitar 100 m dari "Zeta", sekitar 10 km dari "Apotek"
        $a = app(AttendanceService::class)->checkIn($employee, -6.9543, 107.5347, 'photo.jpg');

        $this->assertSame($near->id, $a->branch_id);
        $this->assertTrue($a->flag_out_of_radius);
        $this->assertLessThan(500, $a->check_in_distance_m);
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
    }
}
