<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\BusinessTrip;
use App\Models\LeaveRequest;
use App\Services\SubmissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

        $query = $query
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($scope, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($scope)))
            ->latest();
        $query = ListQuery::search($query, $request, ['employee.name', 'employee.employee_code']);

        $items = ListQuery::paginate($query, $request);

        return view('admin.pengajuan.index', compact('items', 'type', 'status'));
    }

    public function decide(Request $request, string $type, int $id, SubmissionService $service): RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $model = $this->query($type)->with('employee')->findOrFail($id);

        $scope = $this->branchScope($request);
        abort_if($scope && ! $model->employee->allowedBranches()->contains('id', $scope), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->decide($type, $model, $request->user(), $data['decision'], $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }

    /**
     * Setujui atau tolak banyak pengajuan sekaligus. Pengajuan yang sudah diputuskan
     * atau di luar cabang admin dilewati, dan jumlahnya dilaporkan.
     */
    public function bulkDecide(Request $request, SubmissionService $service): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'ids.required' => 'Pilih minimal satu pengajuan.',
            'ids.min' => 'Pilih minimal satu pengajuan.',
        ]);

        $scope = $this->branchScope($request);
        $items = $this->query($data['type'])->with('employee')->whereIn('id', $data['ids'])->get();

        $done = 0;
        $skipped = 0;
        foreach ($items as $model) {
            if (($scope && ! $model->employee->allowedBranches()->contains('id', $scope))) {
                $skipped++;
                continue;
            }
            try {
                $service->decide($data['type'], $model, $request->user(), $data['decision'], $data['note'] ?? null);
                $done++;
            } catch (ValidationException) {
                $skipped++; // sudah diputuskan sebelumnya
            }
        }

        $skipped += count($data['ids']) - $items->count(); // id yang tidak ditemukan

        $label = $data['decision'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('status', "{$done} pengajuan {$label}."
            .($skipped ? " {$skipped} dilewati (sudah diputuskan atau di luar cabang Anda)." : ''));
    }

    /** @return Builder<AttendanceCorrection|BusinessTrip|LeaveRequest> */
    private function query(string $type): Builder
    {
        return match ($type) {
            'trip' => BusinessTrip::query(),
            'leave' => LeaveRequest::query(),
            default => AttendanceCorrection::query(),
        };
    }
}
