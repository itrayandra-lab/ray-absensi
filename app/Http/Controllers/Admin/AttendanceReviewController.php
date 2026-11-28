<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceReviewController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $this->branchScope($request);
        $date = $request->query('date', now()->toDateString());
        $branchId = $scope ?? $request->query('branch_id');
        $filter = $request->query('filter', 'all');

        $attendances = Attendance::with(['employee', 'branch'])
            ->whereDate('work_date', $date)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($filter === 'pending', fn ($q) => $q->where('approval_status', Attendance::APPROVAL_PENDING))
            ->when($filter === 'missing', fn ($q) => $q->where('flag_missing_checkout', true))
            ->orderBy('check_in_at')
            ->get();

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'date' => $date,
            'filter' => $filter,
            'branchId' => $branchId,
            'branches' => $scope ? collect() : Branch::orderBy('name')->get(),
        ]);
    }

    public function review(Request $request, Attendance $attendance): RedirectResponse
    {
        $scope = $this->branchScope($request);
        abort_if($scope && $attendance->branch_id !== $scope, 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance->update([
            'approval_status' => $data['decision'],
            'approval_note' => $data['note'] ?? $attendance->approval_note,
        ]);

        return back()->with('status', 'Keputusan approval disimpan.');
    }
}
