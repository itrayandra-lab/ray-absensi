<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BranchCompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private Company $companyC;
    private Branch $homeA;
    private Branch $sharedSite;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->companyA = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->companyB = Company::create(['code' => 'BBB', 'nama' => 'PT B']);
        $this->companyC = Company::create(['code' => 'CCC', 'nama' => 'PT C']);

        $this->homeA = Branch::create(['name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->homeA->companies()->sync([$this->companyA->id]);

        // Satu lokasi menerima dua perusahaan: A dan B
        $this->sharedSite = Branch::create(['name' => 'Site Bersama', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->sharedSite->companies()->sync([$this->companyA->id, $this->companyB->id]);

        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employeeOf(Company $company, string $code): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $this->homeA->id, 'work_schedule_id' => $this->schedule->id,
        ]);
    }

    public function test_branch_can_accept_many_companies(): void
    {
        $this->assertCount(2, $this->sharedSite->companies);
    }

    public function test_employee_of_linked_company_can_check_in_at_branch_without_manual_permission(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $employeeB = $this->employeeOf($this->companyB, 'B001');

        // Karyawan PT B, cabang utama di Kantor A. Site Bersama menerima PT B.
        $a = app(AttendanceService::class)->checkIn($employeeB, -6.3, 106.9, 'photo.jpg');

        $this->assertSame($this->sharedSite->id, $a->branch_id);
        $this->assertFalse($a->flag_out_of_radius);
    }

    public function test_employee_of_unlinked_company_cannot_use_branch(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $employeeC = $this->employeeOf($this->companyC, 'C001');

        $a = app(AttendanceService::class)->checkIn($employeeC, -6.3, 106.9, 'photo.jpg');

        // Tidak diizinkan di Site Bersama, jadi dicatat ke cabang utama dengan flag luar radius
        $this->assertSame($this->homeA->id, $a->branch_id);
        $this->assertTrue($a->flag_out_of_radius);
        $this->assertSame(Attendance::APPROVAL_PENDING, $a->approval_status);
    }

    public function test_admin_must_choose_at_least_one_company_for_branch(): void
    {
        $admin = User::create([
            'name' => 'Super', 'email' => 'super@test.id', 'password' => 'password', 'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($admin)->post(route('admin.branches.store'), [
            'name' => 'Cabang Baru', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100,
        ])->assertSessionHasErrors('company_ids');

        $this->actingAs($admin)->post(route('admin.branches.store'), [
            'name' => 'Cabang Baru', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100,
            'company_ids' => [$this->companyB->id, $this->companyC->id],
        ])->assertSessionHasNoErrors();

        $branch = Branch::where('name', 'Cabang Baru')->firstOrFail();
        $this->assertCount(2, $branch->companies);
    }
}
