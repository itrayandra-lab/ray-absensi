<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Exports\AttendanceDetailExport;
use App\Exports\AttendanceRecapExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Services\AttendanceDetailService;
use App\Services\AttendanceImportService;
use App\Services\RecapService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, RecapService $recap): View
    {
        [$month, $branchId] = $this->params($request);

        return view('admin.reports.index', [
            'month' => $month,
            'branchId' => $branchId,
            'branches' => $this->branchOptions($request),
            'rows' => ListQuery::paginateCollection(
                $recap->monthlyRecap($month, $branchId),
                $request,
                ['name', 'employee_code', 'company', 'branch', 'division', 'position']
            ),
        ]);
    }

    public function export(Request $request, RecapService $recap, AttendanceDetailService $detail): BinaryFileResponse
    {
        // Export satu karyawan: detail per hari, sama dengan tabel di halaman detail
        if ($code = $request->query('employee_code')) {
            return $this->exportEmployee($request, $code, $detail);
        }

        [$month, $branchId] = $this->params($request);
        $rows = $recap->monthlyRecap($month, $branchId);

        return Excel::download(new AttendanceRecapExport($rows), 'rekap-absensi-'.$month.'.xlsx');
    }

    private function exportEmployee(Request $request, string $code, AttendanceDetailService $detail): BinaryFileResponse
    {
        $employee = Employee::where('employee_code', $code)->firstOrFail();
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);

        $label = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : AttendanceDetailService::periodLabel(now());
        [$start, $end] = AttendanceDetailService::period($label);

        // Build mengurutkan terbaru dulu; file dibuat dari tanggal paling awal
        $days = array_reverse($detail->build($employee, $start, 'semua', $end)['days']);

        return Excel::download(
            new AttendanceDetailExport($employee, $days),
            'detail-absensi-'.$code.'-'.$label->format('Y-m').'.xlsx',
        );
    }

    /** Detail absensi satu karyawan per hari, dengan ringkasan bulan itu. */
    public function detail(Request $request, Employee $employee, AttendanceDetailService $detail): View
    {
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);

        // Periode payroll (26–25), diberi label bulan. Tanpa parameter bulan, pakai periode hari ini.
        $label = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : AttendanceDetailService::periodLabel(now());
        [$periodStart, $periodEnd] = AttendanceDetailService::period($label);
        $result = $detail->build($employee, $periodStart, 'semua', $periodEnd);

        return view('admin.reports.detail', [
            'employee' => $employee,
            'month' => $label,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'prevMonth' => $label->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $label->copy()->addMonth()->format('Y-m'),
            'days' => $result['days'],
            'summary' => $result['summary'],
        ]);
    }

    private function params(Request $request): array
    {
        $month = $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $scope = $this->branchScope($request);
        $branchId = $scope ?? $request->query('branch_id');

        return [$month, $branchId ?: null];
    }

    private function branchOptions(Request $request)
    {
        return $this->branchScope($request) ? collect() : Branch::orderBy('name')->get();
    }

    /** Template import = susunan kolom yang sama dengan Export per karyawan (Aksi > Export). */
    public function importTemplate(): BinaryFileResponse
    {
        $example = [['date' => Carbon::parse('2026-12-01'), 'hours' => '08:00–17:00', 'label' => 'Hadir', 'in' => '08:00', 'out' => '17:00', 'ot_in' => null, 'ot_out' => null, 'leave_type' => null]];

        return Excel::download(new AttendanceDetailExport(new Employee(['employee_code' => '1803', 'name' => 'Contoh Karyawan']), $example), 'template-import-absensi.xlsx');
    }

    public function import(): View
    {
        return view('admin.reports.import');
    }

    /** Langkah 1: file diunggah dan dianalisis (dry run), belum ada yang ditulis. */
    public function importPreview(Request $request, AttendanceImportService $service): View|\Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        $directory = storage_path('app/imports/previews');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $path = $request->file('file')->move($directory, \Illuminate\Support\Str::uuid().'.'.$request->file('file')->getClientOriginalExtension())->getPathname();

        try {
            $report = $service->run($path, true, [], true);
        } catch (\Throwable $e) {
            @unlink($path);

            return back()->withErrors(['file' => $e->getMessage()]);
        }

        session(['attendance_import' => ['path' => $path, 'name' => $request->file('file')->getClientOriginalName()]]);

        return view('admin.reports.import-preview', ['report' => $report, 'name' => $request->file('file')->getClientOriginalName()]);
    }

    /** Langkah 2: simpan file yang sudah di-preview, wajib centang konfirmasi. */
    public function importStore(Request $request, AttendanceImportService $service): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'accepted']], ['confirm.accepted' => 'Centang dulu pernyataan bahwa data sudah benar sebelum import.']);

        $pending = session('attendance_import');
        if (! $pending || ! is_file($pending['path'])) {
            return redirect()->route('admin.reports.import')->with('error', 'Preview tidak ditemukan atau sudah kedaluwarsa. Upload file lagi.');
        }

        $report = $service->run($pending['path'], false, [], true);
        @unlink($pending['path']);
        session()->forget('attendance_import');

        return redirect()->route('admin.reports.index')
            ->with('status', "Impor selesai: {$report['imported']} baru, {$report['updated']} diperbarui, {$report['unchanged']} sama, ".count($report['failed']).' gagal.');
    }
}
