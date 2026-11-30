<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Exports\AttendanceRecapExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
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

    public function export(Request $request, RecapService $recap): BinaryFileResponse
    {
        [$month, $branchId] = $this->params($request);
        $rows = $recap->monthlyRecap($month, $branchId);

        $name = 'rekap-absensi-'.$month.'.xlsx';

        return Excel::download(new AttendanceRecapExport($rows), $name);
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
}
