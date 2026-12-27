<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Exports\AttendanceDetailExport;
use App\Exports\AttendanceImportTemplateExport;
use App\Exports\AttendanceRecapExport;
use App\Exports\OutsideWorkImportTemplateExport;
use App\Exports\OutsideWorkRecapExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Services\AttendanceDetailService;
use App\Services\AttendanceImportService;
use App\Services\OutsideWorkImportService;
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

    /** Rekap di luar jam kerja: dinas, izin/cuti/sakit, dan lembur per karyawan. */
    public function outside(Request $request, RecapService $recap): View
    {
        [$month, $branchId] = $this->params($request);

        return view('admin.reports.outside', [
            'month' => $month,
            'branchId' => $branchId,
            'branches' => $this->branchOptions($request),
            'rows' => ListQuery::paginateCollection(
                $recap->outsideWorkRecap($month, $branchId),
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

        // Filter dari kartu ringkasan yang diklik (nama key summary); default semua hari
        $filters = ['semua', 'absen', 'hadir_kerja', 'hadir_libur', 'dinas', 'izin', 'terlambat', 'tepat', 'tanpa', 'tidak_pulang', 'libur', 'payroll', 'lembur_jam'];
        $filter = in_array($request->query('filter'), $filters, true) ? $request->query('filter') : 'semua';
        $result = $detail->build($employee, $periodStart, $filter, $periodEnd);

        return view('admin.reports.detail', [
            'employee' => $employee,
            'month' => $label,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'prevMonth' => $label->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $label->copy()->addMonth()->format('Y-m'),
            'days' => $result['days'],
            'summary' => $result['summary'],
            'filter' => $filter,
        ]);
    }

    /** Halaman baru detail satu pengajuan (dinas/izin-cuti/lembur) dari Rekap Diluar Jam Kerja: data pengajuan + hari-hari terkait. */
    public function submission(Request $request, string $type, int $id, AttendanceDetailService $detail): View
    {
        $models = [
            'trip' => \App\Models\BusinessTrip::class,
            'leave' => \App\Models\LeaveRequest::class,
            'overtime' => \App\Models\OvertimeRequest::class,
        ];
        abort_unless(isset($models[$type]), 404);

        $submission = $models[$type]::with(['employee', 'reviewer'])->findOrFail($id);
        $employee = $submission->employee;

        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);

        // Rentang hari yang ditampilkan: rentang pengajuan itu sendiri (lembur: satu hari itu)
        $rangeStart = $type === 'overtime' ? $submission->work_date : $submission->start_date;
        $rangeEnd = $type === 'overtime' ? $submission->work_date : $submission->end_date;
        $days = array_reverse($detail->build($employee, $rangeStart->copy()->startOfDay(), 'semua', $rangeEnd->copy()->endOfDay())['days']);

        $monthLabel = AttendanceDetailService::periodLabel($rangeStart);
        $backMonth = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month') : $monthLabel->format('Y-m');

        return view('admin.reports.submission', [
            'type' => $type,
            'submission' => $submission,
            'employee' => $employee,
            'days' => $days,
            'detailFilter' => match ($type) { 'trip' => 'dinas', 'leave' => 'izin', default => 'lembur_jam' },
            'monthLabel' => $monthLabel->format('Y-m'),
            'backMonth' => $backMonth,
        ]);
    }

    /** Export Excel Rekap Diluar Jam Kerja (periode & cabang mengikuti filter halaman). */
    public function outsideExport(Request $request, RecapService $recap): BinaryFileResponse
    {
        [$month, $branchId] = $this->params($request);

        return Excel::download(new OutsideWorkRecapExport($recap->outsideWorkRecap($month, $branchId)), 'rekap-diluar-jam-kerja-'.$month.'.xlsx');
    }

    /** Template import Dinas/Izin-Cuti/Lembur (header Bahasa Indonesia; Inggris juga diterima). */
    public function outsideImportTemplate(): BinaryFileResponse
    {
        return Excel::download(new OutsideWorkImportTemplateExport, 'template-import-diluar-jam-kerja.xlsx');
    }

    public function outsideImport(): View
    {
        return view('admin.reports.outside-import');
    }

    /** Langkah 1 import diluar jam kerja: file dianalisis (dry run), belum ada yang ditulis. */
    public function outsideImportPreview(Request $request, OutsideWorkImportService $service): View|\Illuminate\Http\RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480']]);

        $directory = storage_path('app/imports/previews');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $path = $request->file('file')->move($directory, \Illuminate\Support\Str::uuid().'.'.$request->file('file')->getClientOriginalExtension())->getPathname();

        try {
            $report = $service->run($path, true, $request->user(), $this->branchScope($request));
        } catch (\Throwable $e) {
            @unlink($path);

            return back()->withErrors(['file' => $e->getMessage()]);
        }

        session(['outside_import' => ['path' => $path, 'name' => $request->file('file')->getClientOriginalName()]]);

        return view('admin.reports.outside-import-preview', ['report' => $report, 'name' => $request->file('file')->getClientOriginalName()]);
    }

    /** Langkah 2 import diluar jam kerja: simpan sebagai pengajuan approved, wajib centang konfirmasi. */
    public function outsideImportStore(Request $request, OutsideWorkImportService $service): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'accepted']], ['confirm.accepted' => 'Centang dulu pernyataan bahwa data sudah benar sebelum import.']);

        $pending = session('outside_import');
        if (! $pending || ! is_file($pending['path'])) {
            return redirect()->route('admin.reports.outside-import')->with('error', 'Preview tidak ditemukan atau sudah kedaluwarsa. Upload file lagi.');
        }

        $report = $service->run($pending['path'], false, $request->user(), $this->branchScope($request));
        @unlink($pending['path']);
        session()->forget('outside_import');

        return redirect()->route('admin.reports.outside')
            ->with('status', "Impor selesai: {$report['imported']} pengajuan dibuat (Dinas {$report['trips']}, Izin/Cuti {$report['leaves']}, Lembur {$report['overtimes']}), ".count($report['failed']).' gagal.');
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

    /** Template import 15 kolom (Employee ID* dan Date* wajib); format tanggal/jam divalidasi per baris saat import. */
    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new AttendanceImportTemplateExport, 'template-import-absensi.xlsx');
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
