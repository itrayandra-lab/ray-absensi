<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\BusinessTrip;
use App\Models\LeaveRequest;
use App\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Persetujuan pengajuan karyawan oleh admin (super admin: semua, admin cabang: cabangnya). */
class SubmissionReviewController extends Controller
{
    private const TYPES = ['correction', 'trip', 'leave'];

    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : 'correction';
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->query('status') : 'pending';
        $scope = $this->branchScope($request);

        $query = match ($type) {
            'trip' => BusinessTrip::with('employee.branch'),
            'leave' => LeaveRequest::with('employee.branch'),
            default => AttendanceCorrection::with('employee.branch'),
        };

        $items = $query
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($scope, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($scope)))
            ->latest()
            ->limit(100)
            ->get();

        return view('admin.pengajuan.index', compact('items', 'type', 'status'));
    }

    public function decide(Request $request, string $type, int $id, SubmissionService $service): RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $model = match ($type) {
            'trip' => BusinessTrip::with('employee')->findOrFail($id),
            'leave' => LeaveRequest::with('employee')->findOrFail($id),
            default => AttendanceCorrection::with('employee')->findOrFail($id),
        };

        $scope = $this->branchScope($request);
        abort_if($scope && ! $model->employee->allowedBranches()->contains('id', $scope), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->decide($type, $model, $request->user(), $data['decision'], $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }
}
