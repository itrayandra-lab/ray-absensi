<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OvertimeRequest;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Daftar dan cetak Surat Perintah Lembur (SPL) yang sudah terbit. */
class SplController extends Controller
{
    public function index(Request $request): View
    {
        $from = $this->date($request->query('from'), now()->startOfMonth());
        $to = $this->date($request->query('to'), now()->endOfMonth());
        $scope = $this->branchScope($request);

        $query = OvertimeRequest::with(['employee.branch', 'reviewer'])
            ->whereNotNull('spl_number')
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
            ->when($scope, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($scope)))
            ->orderByDesc('work_date')
            ->orderBy('start_time');
        $query = ListQuery::search($query, $request, ['employee.name', 'employee.employee_code', 'spl_number']);

        return view('admin.spl.index', [
            'items' => ListQuery::paginate($query, $request),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function show(Request $request, OvertimeRequest $overtime): View
    {
        abort_if($overtime->spl_number === null, 404);
        $scope = $this->branchScope($request);
        abort_if($scope && ! $overtime->employee->allowedBranches()->contains('id', $scope), 404);

        return view('admin.spl.show', ['item' => $overtime->load(['employee.branch', 'employee.position', 'reviewer'])]);
    }

    private function date(?string $value, Carbon $default): Carbon
    {
        return $value && strtotime($value) ? Carbon::parse($value)->startOfDay() : $default->startOfDay();
    }
}