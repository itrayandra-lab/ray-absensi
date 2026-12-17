<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmployeeMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $code, array $attributes = []): Employee
    {
        $company = Company::firstOrCreate(['code' => 'LBS'], ['nama' => 'LABCOS']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);

        return Employee::create(array_merge([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id,
        ], $attributes));
    }

    private function hrExcel(array $rows): string
    {
        $headers = ['Employee ID', 'Name', 'Email', 'NIK (NPWP 16 digit)', 'Date Of Birth', 'Phone Number', 'Gender',
            'Join Date', 'Employment Status End Date', 'Bank Account', 'Branch Name', 'BPJS Kesehatan'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $path = sys_get_temp_dir().'/hr-'.uniqid().'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    public function test_import_fills_empty_fields_and_never_overwrites_humora_data(): void
    {
        $existing = $this->employee('K100', ['phone' => '081200000000', 'join_date' => '2020-01-01']);

        $path = $this->hrExcel([
            ['K100', 'Nama Excel', 'excel@mail.test', '3214025103010006', '1990-05-17', '+6281111111111', 'Perempuan',
                '2021-02-02', '2027-01-01', '706227190200', 'PT. LUNARAY CAHYA ABADI', '0001443724356'],
            ['K101', 'Karyawan Baru', 'baru@mail.test', null, '1995-03-11', '+6281322111938', 'Perempuan',
                '2026-10-26', null, null, 'PT. LABCOS INOVASI INDONESIA', null],
        ]);

        $this->artisan('employees:import-hr', ['path' => $path, '--commit' => true])->assertSuccessful();

        $existing->refresh();
        $this->assertSame('1990-05-17', $existing->birth_date->format('Y-m-d'));
        $this->assertSame('3214025103010006', $existing->nik);
        $this->assertSame('706227190200', $existing->bank_account);
        // Data Humora tetap menang
        $this->assertSame('081200000000', $existing->phone);
        $this->assertSame('2020-01-01', $existing->join_date->format('Y-m-d'));
        // Email kosong di Humora, jadi diisi dari Excel
        $this->assertSame('excel@mail.test', $existing->email);

        $new = Employee::where('employee_code', 'K101')->first();
        $this->assertNotNull($new);
        $this->assertSame('081322111938', $new->phone);
        $this->assertSame('LABCOS', $new->company->nama);

        @unlink($path);
    }

    public function test_sensitive_fields_are_visible_only_with_permission(): void
    {
        $employee = $this->employee('K200', ['nik' => '3214025103010006', 'contract_end_date' => '2027-01-01']);

        $admin = User::factory()->create(['role' => User::ROLE_HR]);
        $admin->syncRoles([]);
        $admin->syncPermissions([]);
        $admin->givePermissionTo(Permission::findOrCreate('admin.access', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('employees.manage', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('data.all_branches', 'web'));

        $this->actingAs($admin)->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertDontSee('name="nik"', false)
            ->assertDontSee('name="contract_end_date"', false);

        $admin->givePermissionTo(Permission::findOrCreate('employees.sensitive', 'web'));
        $this->actingAs($admin)->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertSee('name="nik"', false)
            ->assertDontSee('name="contract_end_date"', false);
    }

    public function test_user_without_permission_cannot_overwrite_sensitive_fields(): void
    {
        $employee = $this->employee('K300', ['nik' => '3214025103010006']);

        $admin = User::factory()->create(['role' => User::ROLE_HR]);
        $admin->syncRoles([]);
        $admin->syncPermissions([]);
        $admin->givePermissionTo(Permission::findOrCreate('admin.access', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('employees.manage', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('data.all_branches', 'web'));

        $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'employee_code' => 'K300', 'name' => 'Karyawan K300', 'company_id' => $employee->company_id, 'status' => 'Active',
            'branch_id' => $employee->branch_id, 'nik' => '9999999999999999',
        ])->assertRedirect();

        $this->assertSame('3214025103010006', $employee->fresh()->nik);
    }
}
