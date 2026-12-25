<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Employee;
use App\Models\User;
use App\Services\AssessmentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AssessmentImportTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $user = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Permission::findOrCreate('assessments.manage', 'web');
        $user->givePermissionTo(['admin.access', 'assessments.manage']);

        return $user;
    }

    private function employee(string $code): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code,
            'email' => uniqid().'@test.id', 'status' => 'Active',
        ]);
    }

    /** @param list<array> $rows */
    private function makeXlsx(array $rows, array $header = ['No', 'ID Karyawan', 'Nama', 'Link PDF']): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(array_merge([$header], $rows));

        $path = tempnam(sys_get_temp_dir(), 'assessments-').'.xlsx';
        (new XlsxWriter($spreadsheet))->save($path);

        return $path;
    }

    public function test_service_imports_matches_and_reports_skipped_rows(): void
    {
        $this->employee('1803');

        $path = $this->makeXlsx([
            [1, 1803, 'RINA', 'https://drive.google.com/file/d/abc/view?usp=sharing'],
            [2, '99999', 'Tidak Ada', 'https://drive.google.com/file/d/xyz/view?usp=sharing'],
            [3, '1803', 'RINA', 'bukan-url'],
        ]);

        $report = app(AssessmentImportService::class)->run($path, commit: false);

        $this->assertSame(1, $report['imported']);
        $this->assertSame(2, $report['skipped']);
        $this->assertSame(0, Assessment::count()); // dry-run: tidak menulis
    }

    public function test_service_rerun_updates_instead_of_duplicating(): void
    {
        $employee = $this->employee('1803');
        $path = $this->makeXlsx([
            [1, 1803, 'RINA', 'https://drive.google.com/file/d/abc/view?usp=sharing'],
        ]);

        $first = app(AssessmentImportService::class)->run($path, commit: true, userId: $this->manager()->id);
        $second = app(AssessmentImportService::class)->run($path, commit: true);

        $this->assertSame(1, $first['imported']);
        $this->assertSame(1, $second['updated']);
        $this->assertSame(1, $employee->assessments()->count());
        $this->assertSame('Profil Individu', Assessment::first()->title);
        $this->assertNull(Assessment::first()->score);
    }

    public function test_service_reads_score_and_notes_per_row(): void
    {
        $this->employee('1803');
        $this->employee('15021');

        $path = $this->makeXlsx([
            [1, 1803, 'RINA', 85.5, 'https://drive.google.com/file/d/abc/view', 'Keterangan baris 1'],
            [2, 15021, 'PUTTY', null, 'https://drive.google.com/file/d/xyz/view', null],
            [3, 1803, 'RINA', 'bukan-angka', 'https://drive.google.com/file/d/bad/view', 'x'],
        ], ['No', 'ID Karyawan', 'Nama', 'Nilai', 'Link PDF', 'Keterangan']);

        $report = app(AssessmentImportService::class)->run($path, commit: true, notes: 'Keterangan global');

        $this->assertSame(2, $report['imported']);
        $this->assertSame(1, $report['skipped']); // nilai tidak valid

        $first = Assessment::where('link', 'https://drive.google.com/file/d/abc/view')->firstOrFail();
        $this->assertSame('85.50', $first->score);
        $this->assertSame('Keterangan baris 1', $first->notes); // baris menang atas global

        $second = Assessment::where('link', 'https://drive.google.com/file/d/xyz/view')->firstOrFail();
        $this->assertNull($second->score);
        $this->assertSame('Keterangan global', $second->notes); // kosong di Excel -> pakai global
    }

    public function test_template_downloads_complete_excel(): void
    {
        $response = $this->actingAs($this->manager())->get(route('admin.assessments.import.template'));

        $response->assertOk();
        $this->assertStringContainsString('template-assessment.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_previews_then_confirms_before_import(): void
    {
        $this->employee('1803');
        $path = $this->makeXlsx([
            [1, 1803, 'RINA', 'https://drive.google.com/file/d/abc/view?usp=sharing'],
            [2, '99999', 'Tidak Ada', 'https://drive.google.com/file/d/xyz/view?usp=sharing'],
            [3, 1803, 'RINA', 'https://drive.google.com/file/d/abc/view?usp=sharing'],
        ]);

        // Langkah 1: preview — belum ada yang ditulis, status per baris terlihat
        $this->actingAs($this->manager())
            ->post(route('admin.assessments.import.preview'), [
                'file' => new UploadedFile($path, 'link-profil.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])->assertOk()
            ->assertSee('Preview Import')
            ->assertSee('99999')
            ->assertSee('Duplikat')
            ->assertSee('name="confirm"', false);

        $this->assertSame(0, Assessment::count());

        // Langkah 2 tanpa centang: ditolak
        $this->actingAs($this->manager())
            ->post(route('admin.assessments.import.store'), [])
            ->assertSessionHasErrors('confirm');
        $this->assertSame(0, Assessment::count());

        // Langkah 2 dengan centang: terimpor, baris terlewat dilaporkan
        $this->actingAs($this->manager())
            ->post(route('admin.assessments.import.store'), ['confirm' => '1'])
            ->assertRedirect(route('admin.assessments.index'))
            ->assertSessionHas('warnings');

        $this->assertSame(1, Assessment::count());
        $this->assertNull(Assessment::first()->notes);
    }
}
