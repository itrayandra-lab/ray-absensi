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

/** Rekap bulanan: tombol export per karyawan dan tanpa sticky kolom nama. */
class ReportEmployeeExportTest extends TestCase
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

    private function employee(string $code): Employee
    {
        $user = User::create(['name' => 'User '.$code, 'email' => $code.'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);

        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->branch->id, 'work_schedule_id' => $this->schedule->id, 'user_id' => $user->id,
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

    public function test_row_export_link_only_shows_with_export_permission(): void
    {
        $this->employee('E001');

        $withExport = $this->admin(['reports.view', 'reports.export']);
        $this->actingAs($withExport)->get(route('admin.reports.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('employee_code=E001', false);

        $viewOnly = $this->admin(['reports.view']);
        $this->actingAs($viewOnly)->get(route('admin.reports.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('employee_code=E001', false);
    }

    public function test_export_requires_export_permission(): void
    {
        $this->employee('E001');

        $this->actingAs($this->admin(['reports.view']))
            ->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'E001']))
            ->assertForbidden();
    }

    public function test_detail_export_uses_talenta_columns(): void
    {
        $employee = $this->employee('E001');
        $export = new \App\Exports\AttendanceDetailExport($employee, [[
            'date' => \Illuminate\Support\Carbon::parse('2026-11-26'), 'label' => 'Hadir', 'kehadiran' => 'Hadir', 'ketepatan' => 'Tepat waktu',
            'in' => '08:00', 'out' => '17:00', 'duration' => 9.0, 'payroll' => 1, 'ot_hours' => 0, 'ot_in' => null, 'ot_out' => null,
            'hours' => '08:00–17:00', 'leave_type' => null, 'pending' => false, 'noPunch' => false, 'hasPunch' => true,
        ]]);

        $this->assertSame('Employee ID*', $export->headings()[0]);
        $this->assertCount(22, $export->headings());
        $row = $export->array()[0];
        $this->assertSame('E001', $row[0]);
        $this->assertSame('2026-11-26', $row[2]);
        $this->assertSame('08:00', $row[6]);
        $this->assertSame('H', $row[8]);
        $this->assertSame('08:00', $row[9]);
        $this->assertSame('Kantor A', $row[21]);
    }

    public function test_outside_work_recap_shows_only_dinas_leave_and_overtime(): void
    {
        $active = $this->employee('E001');
        $idle = $this->employee('E002');
        $trip = \App\Models\BusinessTrip::create([
            'employee_id' => $active->id, 'start_date' => '2026-12-27', 'end_date' => '2026-12-28',
            'destination' => 'Bandung', 'reason' => 'Kunjungan klien', 'status' => 'approved',
        ]);
        \App\Models\LeaveRequest::create([
            'employee_id' => $active->id, 'type' => 'cuti', 'start_date' => '2026-12-29', 'end_date' => '2026-12-29', 'status' => 'approved',
        ]);
        \App\Models\OvertimeRequest::create([
            'employee_id' => $active->id, 'work_date' => '2026-12-30', 'start_time' => '17:00', 'end_time' => '20:00',
            'hours' => 3, 'reason' => 'Selesai pekerjaan', 'status' => 'approved',
        ]);
        // Pengajuan yang belum disetujui tidak ikut terhitung
        \App\Models\BusinessTrip::create([
            'employee_id' => $idle->id, 'start_date' => '2026-12-27', 'end_date' => '2026-12-28',
            'destination' => 'Jakarta', 'status' => 'pending',
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.outside', ['month' => '2027-01']))
            ->assertOk()
            ->assertSee('Rekap Diluar Jam Kerja')
            ->assertSee('Karyawan E001')
            ->assertSee('2</span> hari', false)
            ->assertSee('1 perjalanan dinas')
            ->assertSee('Cuti 1')
            ->assertSee('3</span> jam', false)
            ->assertSee(route('admin.reports.submission', ['type' => 'trip', 'id' => $trip->id, 'month' => '2027-01']), false)
            ->assertDontSee('Karyawan E002');

        // Halaman baru detail pengajuan: data pengajuan + hari dinas + tautan ke detail absensi terfilter
        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.submission', ['type' => 'trip', 'id' => $trip->id]))
            ->assertOk()
            ->assertSee('Pengajuan Dinas')
            ->assertSee('Bandung')
            ->assertSee('Kunjungan klien')
            ->assertSee('Disetujui')
            ->assertSee('filter=dinas', false);
    }

    public function test_outside_export_permission_and_import_flow(): void
    {
        $employee = $this->employee('E001');
        \App\Models\BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-12-27', 'end_date' => '2026-12-28',
            'destination' => 'Bandung', 'status' => 'approved',
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.export']))
            ->get(route('admin.reports.outside.export', ['month' => '2027-01']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=rekap-diluar-jam-kerja-2027-01.xlsx');
        $this->actingAs($this->admin(['reports.view']))
            ->get(route('admin.reports.outside.export', ['month' => '2027-01']))
            ->assertForbidden();

        // Kolom Jenis pada template berupa dropdown Dinas/Cuti/Izin/Sakit/Lembur
        \Maatwebsite\Excel\Facades\Excel::store(new \App\Exports\OutsideWorkImportTemplateExport, 'tmp-template-diluar.xlsx', 'local');
        $validation = \PhpOffice\PhpSpreadsheet\IOFactory::load(\Illuminate\Support\Facades\Storage::disk('local')->path('tmp-template-diluar.xlsx'))
            ->getActiveSheet()->getCell('C2')->getDataValidation();
        $this->assertSame('list', $validation->getType());
        $this->assertStringContainsString('Dinas', $validation->getFormula1());
        \Illuminate\Support\Facades\Storage::disk('local')->delete('tmp-template-diluar.xlsx');

        // Import: 1 dinas + 1 cuti + 1 lembur valid, 1 jenis tidak dikenal, 1 baris kosong
        $sheet = ($book = new \PhpOffice\PhpSpreadsheet\Spreadsheet())->getActiveSheet();
        $sheet->fromArray([(new \App\Exports\OutsideWorkImportTemplateExport)->headings()], null, 'A1');
        $sheet->fromArray([
            ['E001', 'Karyawan E001', 'Dinas', '2026-12-29', '2026-12-30', 'Jakarta', '', '', 'Audit'],
            ['E001', 'Karyawan E001', 'Cuti', '2026-12-31', '2026-12-31', '', '', '', 'Istirahat'],
            ['E001', 'Karyawan E001', 'Lembur', '2026-12-30', '2026-12-30', '', '17:00', '20:00', 'Selesai pekerjaan'],
            ['E001', 'Karyawan E001', 'Libur', '2026-12-30', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
        ], null, 'A2');
        $sheet->getStyle('A1:I10')->getNumberFormat()->setFormatCode('@');
        $stored = tempnam(sys_get_temp_dir(), 'out').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($stored);

        $admin = $this->admin(['reports.view', 'reports.import']);
        $file = new \Illuminate\Http\UploadedFile($stored, 'diluar.xlsx', null, null, true);
        $this->actingAs($admin)->get(route('admin.reports.outside-import'))->assertOk()->assertSee('template ini');
        $this->actingAs($admin)->post(route('admin.reports.outside.import.preview'), ['file' => $file])
            ->assertOk()->assertSee('Akan dibuat')->assertSee('Jenis tidak dikenali');
        $this->assertSame(1, \App\Models\BusinessTrip::count()); // preview belum menulis (hanya trip dari fixture)

        $this->actingAs($admin)->post(route('admin.reports.outside.import.store'), ['confirm' => 1])
            ->assertRedirect(route('admin.reports.outside'));
        $this->assertSame(2, \App\Models\BusinessTrip::count());
        $this->assertSame(1, \App\Models\LeaveRequest::count());
        $this->assertSame(1, \App\Models\OvertimeRequest::count());
        $overtime = \App\Models\OvertimeRequest::first();
        $this->assertSame('approved', $overtime->status);
        $this->assertNotNull($overtime->spl_number);
    }

    public function test_single_employee_export_returns_file_and_unknown_code_is_404(): void
    {
        $this->employee('E001');
        $this->employee('E002');
        $admin = $this->admin(['reports.view', 'reports.export']);

        $this->actingAs($admin)->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'E001']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=detail-absensi-E001-2026-12.xlsx');

        $this->actingAs($admin)->get(route('admin.reports.export', ['month' => '2026-12', 'employee_code' => 'NOPE']))
            ->assertNotFound();
    }
}