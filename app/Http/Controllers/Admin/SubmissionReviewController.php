<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\BusinessTrip;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Services\SubmissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Persetujuan pengajuan karyawan oleh admin (super admin: semua, admin cabang: cabangnya). */
class SubmissionReviewController extends Controller
{
    private const TYPES = ['correction', 'trip', 'leave', 'overtime'];

    public function index(Request $request): View
    {
        $reviewTypes = $this->reviewTypes($request);
        abort_if($reviewTypes === [], 403);

        $type = in_array($request->query('type'), $reviewTypes, true) ? $request->query('type') : $reviewTypes[0];
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->query('status') : 'pending';
        $scope = $this->branchScope($request);
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer'],
        ]);
        // Cabang bisa dipilih hanya oleh user yang melihat semua cabang; yang lain tetap dibatasi scope-nya
        $branchId = $scope ?? ($data['branch_id'] ?? null);
        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;
        // Izin/dinas memakai tanggal mulai, koreksi dan lembur memakai tanggal kerja
        $dateColumn = in_array($type, ['trip', 'leave'], true) ? 'start_date' : 'work_date';

        $scoped = fn () => $this->query($type)
            ->when($branchId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($branchId)));

        $statusCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach (array_keys($statusCounts) as $s) {
            $statusCounts[$s] = $scoped()->where('status', $s)->count();
        }
        $statusCounts['all'] = array_sum($statusCounts);

        $query = $scoped()
            ->with(['employee.branch', 'employee.permittedBranches'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($from, fn ($q) => $q->whereDate($dateColumn, '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($dateColumn, '<=', $to))
            // Yang paling lama menunggu didahulukan; status lain menampilkan yang terbaru
            ->when($status === 'pending',
                fn ($q) => $q->orderBy('created_at')->orderBy('id'),
                fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id'));
        $query = ListQuery::search($query, $request, ['employee.name', 'employee.employee_code']);

        $items = ListQuery::paginate($query, $request);

        // Koreksi: cabang tempat karyawan absen pada tanggal itu (dari data absen yang sudah ada)
        $attendanceBranches = [];
        if ($type === 'correction' && $items->isNotEmpty()) {
            $rows = $items->getCollection();
            Attendance::with('branch')
                ->whereIn('employee_id', $rows->pluck('employee_id')->unique())
                // whereDate: kolom tanggal bisa tersimpan dengan jam, tergantung driver database
                ->where(function ($q) use ($rows) {
                    foreach ($rows->pluck('work_date')->map(fn ($d) => $d->toDateString())->unique() as $day) {
                        $q->orWhereDate('work_date', $day);
                    }
                })
                ->get()
                ->each(function (Attendance $a) use (&$attendanceBranches) {
                    $attendanceBranches[$a->employee_id.'|'.$a->work_date->toDateString()] = $a->branch?->name;
                });
        }

        // Jumlah menunggu per jenis, supaya total di Dashboard bisa dicocokkan dengan tiap tab
        $pendingCounts = collect($reviewTypes)->mapWithKeys(fn (string $t) => [$t => $this->query($t)
            ->where('status', 'pending')
            ->when($scope, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($scope)))
            ->count()])->all();

        return view('admin.pengajuan.index', [
            'items' => $items,
            'type' => $type,
            'status' => $status,
            'reviewTypes' => $reviewTypes,
            'pendingCounts' => $pendingCounts,
            'attendanceBranches' => $attendanceBranches,
            'statusCounts' => $statusCounts,
            'branches' => $scope ? collect() : Branch::orderBy('name')->get(),
            'branchId' => $branchId,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function decide(Request $request, string $type, int $id, SubmissionService $service): RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        abort_unless(in_array($type, $this->reviewTypes($request), true), 403);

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

        abort_unless(in_array($data['type'], $this->reviewTypes($request), true), 403);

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

    /**
     * Jenis pengajuan yang boleh diputuskan user: lembur butuh overtime.review,
     * sisanya butuh submissions.review.
     *
     * @return list<string>
     */
    private function reviewTypes(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(self::TYPES, fn (string $type) => $user->can(
            $type === 'overtime' ? 'overtime.review' : 'submissions.review'
        )));
    }

    /** @return Builder<AttendanceCorrection|BusinessTrip|LeaveRequest> */
    private function query(string $type): Builder
    {
        return match ($type) {
            'trip' => BusinessTrip::query(),
            'leave' => LeaveRequest::query(),
            'overtime' => OvertimeRequest::query(),
            default => AttendanceCorrection::query(),
        };
    }
}
