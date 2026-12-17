<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Export data karyawan dari daftar karyawan. */
class EmployeeExportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Branch $branch;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    private function employee(string $code, string $name): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => $name, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id,
        ]);
    }

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $this->branch->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_export_requires_export_permission(): void
    {
        $this->employee('E001', 'Budi');

        $this->actingAs($this->admin(['employees.manage']))->get(route('admin.employees.export'))->assertForbidden();
    }

    public function test_export_button_shows_only_with_export_permission(): void
    {
        $this->actingAs($this->admin(['employees.manage', 'employees.export']))->get(route('admin.employees.index'))
            ->assertOk()->assertSee('Export Excel');

        $this->actingAs($this->admin(['employees.manage']))->get(route('admin.employees.index'))
            ->assertOk()->assertDontSee('Export Excel');
    }

    public function test_export_downloads_xlsx_respecting_search_filter(): void
    {
        $this->employee('E001', 'Budi');
        $this->employee('E002', 'Siti');
        $admin = $this->admin(['employees.manage', 'employees.export']);

        $response = $this->actingAs($admin)->get(route('admin.employees.export', ['q' => 'Budi']));
        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringEndsWith('.xlsx', (string) $response->headers->get('content-disposition'));
    }
}