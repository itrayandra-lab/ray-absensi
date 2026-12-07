<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AttendanceLogExport;
use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLock;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Log absensi: catatan absen semua karyawan dengan filter tanggal, cabang, status, dan pencarian. */
class AttendanceLogController extends Controller
{
    private const STATUSES = [
        'all' => 'Semua',
        'on_time' => 'Tepat waktu',
        'late' => 'Terlambat',
        'dinas' => 'Dinas',
        'flagged' => 'Ada flag',
    ];

    public function index(Request $request): View
    {
        $f = $this->filtered($request);

        return view('admin.logs.index', [
            'logs' => ListQuery::paginate($f['query'], $request),
            'from' => $f['from'],
            'to' => $f['to'],
            'branchId' => $f['branchId'],
            'branches' => $this->branchScope($request) ? collect() : Branch::orderBy('name')->get(),
            'status' => $f['status'],
            'statuses' => self::STATUSES,
            'q' => $f['q'],
        ]);
    }

    /** Export log sesuai filter yang sedang dipakai di layar (semua halaman, bukan hanya halaman ini). */
    public function export(Request $request): BinaryFileResponse
    {
        $f = $this->filtered($request);

        return Excel::download(new AttendanceLogExport($f['query']), "log-absensi-{$f['from']->toDateString()}-{$f['to']->toDateString()}.xlsx");
    }

    /** Filter dan query log yang dipakai bersama oleh halaman dan export. */
    private function filtered(Request $request): array
    {
        $scope = $this->branchScope($request);

        $from = $this->date($request->query('from'), now()->subDays(6));
        $to = $this->date($request->query('to'), now());
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $branchId = $scope ?? ($request->filled('branch_id') ? (int) $request->query('branch_id') : null);
        $status = array_key_exists($request->query('status'), self::STATUSES) ? $request->query('status') : 'all';
        $q = trim((string) $request->query('q', ''));

        $query = Attendance::with(['employee.company', 'employee.workSchedule.days', 'branch'])
            ->whereDate('work_date', '>=', $from->toDateString())
            ->whereDate('work_date', '<=', $to->toDateString())
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->when($status === 'on_time', fn ($query) => $query->where('status', Attendance::STATUS_ON_TIME))
            ->when($status === 'late', fn ($query) => $query->where('status', Attendance::STATUS_LATE))
            ->when($status === 'dinas', fn ($query) => $query->where('status', Attendance::STATUS_DINAS))
            ->when($status === 'flagged', fn ($query) => $query->where(fn ($w) => $w
                ->where('flag_out_of_radius', true)
                ->orWhere('flag_missing_checkout', true)
                ->orWhere('approval_status', Attendance::APPROVAL_PENDING)))
            ->when($q !== '', fn ($query) => $query->whereHas('employee', fn ($e) => $e
                ->where('name', 'like', "%{$q}%")
                ->orWhere('employee_code', 'like', "%{$q}%")))
            ->orderByDesc('work_date')
            ->orderByDesc('check_in_at');

        return compact('query', 'from', 'to', 'branchId', 'status', 'q');
    }

    /** Form edit log (khusus super admin, dibatasi di route). */
    public function edit(Attendance $attendance): View
    {
        return view('admin.logs.edit', [
            'log' => $attendance->load(['employee.company', 'branch', 'editor']),
            'statuses' => [
                Attendance::STATUS_ON_TIME => 'Tepat waktu',
                Attendance::STATUS_LATE => 'Terlambat',
                Attendance::STATUS_DINAS => 'Dinas',
            ],
            'approvals' => [
                Attendance::APPROVAL_AUTO => 'Otomatis',
                Attendance::APPROVAL_PENDING => 'Menunggu persetujuan',
                Attendance::APPROVAL_APPROVED => 'Disetujui',
                Attendance::APPROVAL_REJECTED => 'Ditolak',
            ],
        ]);
    }

    /** Simpan perubahan log dan catat siapa yang mengubah serta alasannya. */
    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        AttendanceLock::ensureOpen($attendance->work_date, 'edit_reason');

        $data = $request->validate([
            'check_in_at' => ['nullable', 'date', 'required_with:check_out_at'],
            'check_out_at' => ['nullable', 'date', 'after_or_equal:check_in_at'],
            'status' => ['required', 'in:'.implode(',', [Attendance::STATUS_ON_TIME, Attendance::STATUS_LATE, Attendance::STATUS_DINAS])],
            'approval_status' => ['required', 'in:'.implode(',', [
                Attendance::APPROVAL_AUTO, Attendance::APPROVAL_PENDING, Attendance::APPROVAL_APPROVED, Attendance::APPROVAL_REJECTED,
            ])],
            'approval_note' => ['nullable', 'string', 'max:255'],
            'edit_reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'check_out_at.after_or_equal' => 'Jam pulang harus sama atau setelah jam masuk.',
            'edit_reason.required' => 'Alasan perubahan wajib diisi.',
            'edit_reason.min' => 'Alasan perubahan minimal 5 karakter.',
        ]);

        $attendance->update([
            'check_in_at' => $data['check_in_at'] ?? null,
            'check_out_at' => $data['check_out_at'] ?? null,
            'status' => $data['status'],
            'approval_status' => $data['approval_status'],
            'approval_note' => $data['approval_note'] ?? null,
            'edited_by' => $request->user()->id,
            'edited_at' => now(),
            'edit_reason' => $data['edit_reason'],
        ]);

        return redirect()->route('admin.logs.index', $request->only(['from', 'to', 'branch_id', 'status', 'q']))
            ->with('status', 'Log absensi diperbarui dan perubahannya tercatat.');
    }

    private function date(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default->copy()->startOfDay();
        } catch (\Throwable) {
            return $default->copy()->startOfDay();
        }
    }
}
