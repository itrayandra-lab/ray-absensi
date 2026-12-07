<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLock;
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
        // Dibuka dari kartu Dashboard: tampilkan semua tanggal, sama dengan angka di kartu
        $filter = $request->query('filter', 'all');
        // Antrean "menunggu" tanpa tanggal dipilih menampilkan semua tanggal, sama dengan angka di sidebar dan Dashboard
        $allDates = $request->boolean('semua_tanggal') || ($filter === 'pending' && ! $request->filled('date'));
        $branchId = $scope ?? $request->query('branch_id');

        $query = Attendance::with(['employee', 'branch'])
            ->when(! $allDates, fn ($q) => $q->whereDate('work_date', $date))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($filter === 'pending', fn ($q) => $q->where('approval_status', Attendance::APPROVAL_PENDING))
            ->when($filter === 'missing', fn ($q) => $q->where('flag_missing_checkout', true))
            ->orderBy('check_in_at');

        $query = ListQuery::search($query, $request, ['employee.name', 'employee.employee_code']);
        $attendances = ListQuery::paginate($query, $request);

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'date' => $date,
            'allDates' => $allDates,
            'filter' => $filter,
            'branchId' => $branchId,
            'branches' => $scope ? collect() : Branch::orderBy('name')->get(),
        ]);
    }

    public function review(Request $request, Attendance $attendance): RedirectResponse
    {
        $scope = $this->branchScope($request);
        abort_if($scope && $attendance->branch_id !== $scope, 403);
        AttendanceLock::ensureOpen($attendance->work_date, 'decision');

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance->update([
            'approval_status' => $data['decision'],
            'approval_note' => $data['note'] ?? $attendance->approval_note,
        ]);

        return back()->with('status', 'Keputusan persetujuan disimpan.');
    }

    /**
     * Setujui atau tolak banyak absen sekaligus. Hanya absen yang masih menunggu persetujuan
     * dan berada di cabang admin yang diproses.
     */
    public function bulkReview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'ids.required' => 'Pilih minimal satu absen.',
            'ids.min' => 'Pilih minimal satu absen.',
        ]);

        $scope = $this->branchScope($request);

        $query = Attendance::whereIn('id', $data['ids'])
            ->where('approval_status', Attendance::APPROVAL_PENDING)
            ->when($scope, fn ($q) => $q->where('branch_id', $scope))
            // Tanggal yang sudah dikunci tidak boleh berubah lewat aksi massal
            ->when(AttendanceLock::latest(), fn ($q, $lock) => $q->whereDate('work_date', '>', $lock->locked_through->toDateString()));

        $updates = ['approval_status' => $data['decision']];
        if (! empty($data['note'])) {
            $updates['approval_note'] = $data['note'];
        }

        $done = $query->update($updates);
        $skipped = count(array_unique($data['ids'])) - $done;

        $label = $data['decision'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('status', "{$done} absen {$label}."
            .($skipped > 0 ? " {$skipped} dilewati (sudah diputuskan, sudah dikunci, atau di luar cabang Anda)." : ''));
    }
}
