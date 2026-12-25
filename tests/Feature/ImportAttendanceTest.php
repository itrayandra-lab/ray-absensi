<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ImportAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function file(array $rows): string
    {
        $sheet = ($book = new Spreadsheet())->getActiveSheet();
        $sheet->fromArray(['Employee ID*', 'Full Name', 'Date*', 'Schedule In', 'Attendance Code', 'Check In', 'Check Out'], null, 'A1');
        $sheet->fromArray($rows, null, 'A2');
        $sheet->getStyle('A1:G20')->getNumberFormat()->setFormatCode('@');
        $path = tempnam(sys_get_temp_dir(), 'att').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);

        return $path;
    }

    private function employee(string $code, bool $withBranch = true): Employee
    {
        $company = Company::firstOrCreate(['code' => 'IMP'], ['nama' => 'PT Impor']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Kantor', 'late_tolerance_minutes' => 5], [1, 2, 3, 4, 5], '08:00', '17:00');

        return Employee::create([
            'employee_code' => $code, 'name' => "Emp {$code}", 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $withBranch ? $branch->id : null, 'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_dry_run_saves_nothing_then_real_run_imports_and_is_repeatable(): void
    {
        $a = $this->employee('A1');
        $this->employee('NOBRANCH', false);
        $path = $this->file([
            ['A1', 'Emp A1', '2026-12-01', '08:00', 'H', '08:04', '17:05'],   // tepat dalam toleransi
            ['A1', 'Emp A1', '2026-12-02', '08:00', 'H', '08:10', ''],        // telat, tanpa pulang
            ['A1', 'Emp A1', '2026-12-03', '22:00', 'H', '22:00', '06:00'],   // shift malam
            ['A1', 'Emp A1', '2026-12-04', '00:00', '', '', ''],              // libur
            ['A1', 'Emp A1', '2026-12-05', '08:00', 'CT', '', ''],            // cuti
            ['ZZZ', 'Tidak ada', '2026-12-01', '08:00', 'H', '08:00', '17:00'],
            ['NOBRANCH', 'Tanpa cabang', '2026-12-01', '08:00', 'H', '08:00', '17:00'],
            ['A1', 'Emp A1', '2026-12-06', '08:00', 'H', '8.00', '17:00'],    // format jam rusak
        ]);

        $this->artisan('import:attendance', ['path' => $path, '--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('attendances', 0);

        $this->artisan('import:attendance', ['path' => $path])->assertSuccessful();
        $this->assertDatabaseCount('attendances', 3);
        $this->assertSame('on_time', Attendance::where('employee_id', $a->id)->whereDate('work_date', '2026-12-01')->value('status'));
        $late = Attendance::where('employee_id', $a->id)->whereDate('work_date', '2026-12-02')->first();
        $this->assertSame('late', $late->status);
        $this->assertTrue($late->flag_missing_checkout);
        $this->assertSame('2026-12-04 06:00:00', Attendance::where('employee_id', $a->id)->whereDate('work_date', '2026-12-03')->value('check_out_at')->toDateTimeString());
        $this->assertSame('approved', $late->approval_status);

        // Jalan lagi: tidak ada duplikat
        $this->artisan('import:attendance', ['path' => $path])->assertSuccessful();
        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_excel_overrides_existing_but_empty_excel_columns_keep_humora(): void
    {
        $a = $this->employee('A1');
        $make = fn (string $d, string $in, ?string $out) => Attendance::create([
            'employee_id' => $a->id, 'branch_id' => $a->branch_id, 'work_date' => $d, 'check_in_at' => "{$d} {$in}",
            'check_out_at' => $out ? "{$d} {$out}" : null, 'status' => 'on_time', 'check_in_photo_path' => 'x.jpg',
        ]);
        $make('2026-12-01', '08:00', '17:00');  // Excel beda jam masuk -> ditimpa, pulang ikut Excel
        $make('2026-12-02', '08:00', '17:30');  // Excel tanpa pulang -> pulang Humora dipertahankan
        $make('2026-12-03', '08:00', '17:00');  // Excel sama persis -> tidak berubah
        $path = $this->file([
            ['A1', 'Emp A1', '2026-12-01', '08:00', 'H', '08:30', '17:10'],
            ['A1', 'Emp A1', '2026-12-02', '08:00', 'H', '07:55', ''],
            ['A1', 'Emp A1', '2026-12-03', '08:00', 'H', '08:00', '17:00'],
            ['A1', 'Emp A1', '2026-12-04', '08:00', 'H', '', ''],   // Excel kosong -> Humora tidak disentuh
        ]);
        $make('2026-12-04', '09:00', '18:00');

        $this->artisan('import:attendance', ['path' => $path, '--dry-run' => true])->assertSuccessful();
        $this->assertSame('08:00', Attendance::whereDate('work_date', '2026-12-01')->first()->check_in_at->format('H:i'));

        $this->artisan('import:attendance', ['path' => $path])->assertSuccessful();
        $d1 = Attendance::whereDate('work_date', '2026-12-01')->first();
        $this->assertSame(['08:30', '17:10', 'late'], [$d1->check_in_at->format('H:i'), $d1->check_out_at->format('H:i'), $d1->status]);
        $this->assertSame('x.jpg', $d1->check_in_photo_path); // foto Humora tetap
        $d2 = Attendance::whereDate('work_date', '2026-12-02')->first();
        $this->assertSame(['07:55', '17:30'], [$d2->check_in_at->format('H:i'), $d2->check_out_at->format('H:i')]);
        $this->assertSame('09:00', Attendance::whereDate('work_date', '2026-12-04')->first()->check_in_at->format('H:i'));
        $this->assertDatabaseCount('attendances', 4);
    }

    public function test_map_option_links_excel_id_to_different_humora_code(): void
    {
        $e = $this->employee('25129');
        $path = $this->file([['25161', 'NURUL', '2026-12-01', '08:00', 'H', '08:00', '17:00']]);

        $this->artisan('import:attendance', ['path' => $path])->assertSuccessful();
        $this->assertDatabaseCount('attendances', 0); // tanpa --map: gagal, tidak tersimpan

        $this->artisan('import:attendance', ['path' => $path, '--map' => ['25161=25129']])->assertSuccessful();
        $this->assertSame($e->id, Attendance::first()->employee_id);

        $this->artisan('import:attendance', ['path' => $path, '--map' => ['salah']])->assertFailed();
    }

    public function test_rejects_file_with_wrong_columns(): void
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray([['foo', 'bar']]);
        $path = tempnam(sys_get_temp_dir(), 'bad').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);

        $this->artisan('import:attendance', ['path' => $path, '--dry-run' => true])->assertFailed();
    }
}
