<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LocationEvent;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Geofence ditegakkan, pengecualian bebas lokasi, dan lokasi absen khusus (event). */
class GeofenceAndEventTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Branch $kantor;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->kantor = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta')); // Senin
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(string $code, bool $bebasLokasi = false, ?Company $company = null): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => ($company ?? $this->company)->id, 'status' => 'Active',
            'branch_id' => $this->kantor->id, 'work_schedule_id' => $this->schedule->id, 'bebas_lokasi' => $bebasLokasi,
        ]);
    }

    private function gathering(): Branch
    {
        return Branch::create(['company_id' => $this->company->id, 'name' => 'Gathering', 'latitude' => -7.0, 'longitude' => 110.0, 'radius_meter' => 100]);
    }

    public function test_check_in_outside_radius_is_rejected_and_nothing_is_recorded(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Kantor');

        try {
            app(AttendanceService::class)->checkIn($this->employee('E001'), -6.3, 106.9, 'photo.jpg');
        } finally {
            $this->assertDatabaseCount('attendances', 0);
        }
    }

    public function test_check_out_outside_radius_is_rejected(): void
    {
        $employee = $this->employee('E001');
        app(AttendanceService::class)->checkIn($employee, -6.2, 106.8, 'photo.jpg');

        Carbon::setTestNow(Carbon::parse('2026-11-30 17:00:00', 'Asia/Jakarta'));
        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkOut($employee, -6.3, 106.9, 'photo.jpg');
    }

    public function test_bebas_lokasi_employee_can_check_in_anywhere_without_flag(): void
    {
        $a = app(AttendanceService::class)->checkIn($this->employee('M001', true), -6.3, 106.9, 'photo.jpg');

        $this->assertNotNull($a->check_in_at);
        $this->assertFalse($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_AUTO, $a->approval_status);
    }

    public function test_event_branch_lets_employee_of_another_company_check_in_on_event_days(): void
    {
        $other = Company::create(['code' => 'BBB', 'nama' => 'PT B']);
        $employee = $this->employee('B001', false, $other);
        $gathering = $this->gathering();
        LocationEvent::create(['name' => 'Gathering akhir tahun', 'branch_id' => $gathering->id, 'start_date' => '2026-11-30', 'end_date' => '2026-12-02']);

        $a = app(AttendanceService::class)->checkIn($employee, -7.0, 110.0, 'photo.jpg');

        $this->assertSame($gathering->id, $a->branch_id);
        $this->assertFalse($a->flag_out_of_radius);
    }

    public function test_event_branch_is_not_allowed_after_event_ends(): void
    {
        $employee = $this->employee('B001');
        $gathering = $this->gathering();
        LocationEvent::create(['name' => 'Gathering', 'branch_id' => $gathering->id, 'start_date' => '2026-11-30', 'end_date' => '2026-11-30']);

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));
        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkIn($employee, -7.0, 110.0, 'photo.jpg');
    }

    public function test_employee_form_flag_is_saved_from_checkbox(): void
    {
        $admin = User::create(['name' => 'HR', 'email' => 'hr@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (['admin.access', 'employees.manage', 'data.all_branches'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $admin->givePermissionTo(['admin.access', 'employees.manage', 'data.all_branches']);

        $payload = [
            'employee_code' => 'E777', 'name' => 'Mobile', 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->kantor->id, 'branch_ids' => [], 'work_schedule_id' => $this->schedule->id,
        ];

        $this->actingAs($admin)->post(route('admin.employees.store'), $payload + ['bebas_lokasi' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue((bool) Employee::where('employee_code', 'E777')->first()->bebas_lokasi);

        $this->actingAs($admin)->put(route('admin.employees.update', Employee::where('employee_code', 'E777')->first()), $payload)->assertSessionHasNoErrors();
        $this->assertFalse((bool) Employee::where('employee_code', 'E777')->first()->bebas_lokasi);
    }

    public function test_location_event_page_requires_its_own_permission(): void
    {
        $user = User::create(['name' => 'Biasa', 'email' => 'biasa@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $this->actingAs($user)->get(route('admin.location-events.index'))->assertForbidden();

        // Punya akses admin lain (rekap) belum cukup
        Permission::findOrCreate('admin.access', 'web');
        Permission::findOrCreate('reports.view', 'web');
        $user->givePermissionTo(['admin.access', 'reports.view']);
        $this->actingAs($user)->get(route('admin.location-events.index'))->assertForbidden();

        Permission::findOrCreate('attendance.location_events', 'web');
        $user->givePermissionTo('attendance.location_events');
        $this->actingAs($user)->post(route('admin.location-events.store'), [
            'name' => 'Gathering', 'branch_id' => $this->kantor->id, 'start_date' => '2026-12-05', 'end_date' => '2026-12-06',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('location_events', ['name' => 'Gathering', 'branch_id' => $this->kantor->id]);
    }
}
