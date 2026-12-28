<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Exports\AttendanceDetailExport;
use App\Exports\AttendanceImportTemplateExport;
use App\Exports\AttendanceRecapExport;
use App\Exports\OutsideWorkImportTemplateExport;
use App\Exports\OutsideWorkRecapExport;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLock;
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
        $filters = ['semua', 'absen', 'hadir_kerja', 'hadir_libur', 'dinas', 'izin', 'cuti', 'sakit', 'terlambat', 'tepat', 'tanpa', 'tidak_pulang', 'libur', 'payroll', 'lembur_jam'];
        $filter = in_array($request->query('filter'), $filters, true) ? $request->query('filter') : 'semua';
        // Semua tanggal dalam periode ditampilkan, termasuk yang belum absen/masa depan
        $result = $detail->build($employee, $periodStart, $filter, $periodEnd, includeFuture: true);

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

    /** Halaman tambah absen manual untuk hari yang belum punya catatan (admin mengabsenkan karyawan). */
    public function createAttendance(Request $request, Employee $employee): View
    {
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);

        $date = $this->attendanceCreateDate($request);

        return view('admin.reports.attendance-create', [
            'employee' => $employee,
            'date' => $date,
            'month' => $this->attendanceMonthForDate($request, $date),
            'defaultStatus' => $this->defaultAttendanceStatus($employee, $date),
            'statuses' => [
                Attendance::STATUS_ON_TIME => 'Tepat waktu',
                Attendance::STATUS_LATE => 'Terlambat',
                Attendance::STATUS_DINAS => 'Dinas',
            ],
            'approvals' => [
                Attendance::APPROVAL_APPROVED => 'Disetujui',
                Attendance::APPROVAL_AUTO => 'Otomatis',
                Attendance::APPROVAL_PENDING => 'Menunggu persetujuan',
                Attendance::APPROVAL_REJECTED => 'Ditolak',
            ],
        ]);
    }

    /** Simpan absen manual baru; tercatat sebagai dibuat admin (edited_by/alasan), lalu kembali ke detail report. */
    public function storeAttendance(Request $request, Employee $employee): \Illuminate\Http\RedirectResponse
    {
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);

        $data = $request->validate([
            'work_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'check_in' => ['nullable', 'date_format:H:i', 'required_with:check_out'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:'.implode(',', [Attendance::STATUS_ON_TIME, Attendance::STATUS_LATE, Attendance::STATUS_DINAS])],
            'approval_status' => ['required', 'in:'.implode(',', [
                Attendance::APPROVAL_AUTO, Attendance::APPROVAL_PENDING, Attendance::APPROVAL_APPROVED, Attendance::APPROVAL_REJECTED,
            ])],
            'approval_note' => ['nullable', 'string', 'max:255'],
            'edit_reason' => ['required', 'string', 'min:5', 'max:255'],
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [
            'work_date.before_or_equal' => 'Tanggal absen tidak boleh di masa depan.',
            'check_in.required_with' => 'Jam masuk wajib diisi bila jam pulang diisi.',
            'edit_reason.required' => 'Alasan penambahan wajib diisi.',
            'edit_reason.min' => 'Alasan penambahan minimal 5 karakter.',
        ]);

        $date = Carbon::parse($data['work_date'])->startOfDay();
        AttendanceLock::ensureOpen($date, 'edit_reason');

        if (Attendance::where('employee_id', $employee->id)->whereDate('work_date', $data['work_date'])->exists()) {
            return back()->withInput()->withErrors(['work_date' => 'Sudah ada catatan absen pada tanggal ini. Gunakan Edit untuk mengubahnya.']);
        }
        $branch = $employee->homeBranch();
        if (! $branch) {
            return back()->withInput()->withErrors(['work_date' => 'Karyawan belum punya cabang absen. Atur cabang atau perusahaannya dulu.']);
        }

        $checkIn = ! empty($data['check_in']) ? Carbon::parse($data['work_date'].' '.$data['check_in']) : null;
        $checkOut = ! empty($data['check_out']) ? Carbon::parse($data['work_date'].' '.$data['check_out']) : null;
        if ($checkIn && $checkOut && $checkOut->lt($checkIn)) {
            $checkOut->addDay(); // shift malam melewati tengah malam
        }

        Attendance::create([
            'employee_id' => $employee->id,
            'branch_id' => $branch->id,
            'work_date' => $data['work_date'],
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'status' => $data['status'],
            'flag_missing_checkout' => $checkIn !== null && $checkOut === null,
            'approval_status' => $data['approval_status'],
            'approval_note' => $data['approval_note'] ?: 'Ditambahkan manual oleh admin dari detail report',
            'edited_by' => $request->user()->id,
            'edited_at' => now(),
            'edit_reason' => $data['edit_reason'],
        ]);

        return redirect()->route('admin.reports.detail', [
            'employee' => $employee,
            'month' => $data['month'] ?? AttendanceDetailService::periodLabel($date)->format('Y-m'),
        ])->with('status', 'Absensi manual ditambahkan untuk '.$date->translatedFormat('d M Y').'.');
    }

    /** Tanggal untuk form tambah absen: dari parameter ?date=YYYY-MM-DD, default hari ini. */
    private function attendanceCreateDate(Request $request): Carbon
    {
        $raw = (string) $request->query('date', '');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);

        return ($parsed !== false && $parsed->format('Y-m-d') === $raw) ? Carbon::parse($raw)->startOfDay() : now()->startOfDay();
    }

    private function attendanceMonthForDate(Request $request, Carbon $date): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? $request->query('month')
            : AttendanceDetailService::periodLabel($date)->format('Y-m');
    }

    /** Status awal form tambah absen: dinas bila sedang dinas disetujui, selain itu tepat waktu. */
    private function defaultAttendanceStatus(Employee $employee, Carbon $date): string
    {
        $onTrip = \App\Models\BusinessTrip::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())->exists();

        return $onTrip ? Attendance::STATUS_DINAS : Attendance::STATUS_ON_TIME;
    }

    /** Halaman edit satu catatan absensi dari tabel detail report. Permission: attendance.logs.edit (route). */
    public function editAttendance(Request $request, Employee $employee, Attendance $attendance): View
    {
        $this->ensureAttendanceOfEmployee($request, $employee, $attendance);

        return view('admin.reports.attendance-edit', [
            'employee' => $employee,
            'attendance' => $attendance->load(['branch', 'editor']),
            'month' => $this->attendanceMonth($request, $attendance),
            'filter' => in_array($request->query('filter'), ['semua', 'hadir_kerja', 'hadir_libur', 'dinas', 'izin', 'cuti', 'sakit', 'terlambat', 'tepat', 'tanpa', 'tidak_pulang', 'libur', 'payroll', 'lembur_jam'], true) ? $request->query('filter') : 'semua',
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

    /** Simpan edit absensi dari detail report; perubahan tercatat (editor, waktu, alasan), lalu kembali ke detail. */
    public function updateAttendance(Request $request, Employee $employee, Attendance $attendance): \Illuminate\Http\RedirectResponse
    {
        $this->ensureAttendanceOfEmployee($request, $employee, $attendance);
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
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'filter' => ['nullable', 'in:semua,hadir_kerja,hadir_libur,dinas,izin,cuti,sakit,terlambat,tepat,tanpa,tidak_pulang,libur,payroll,lembur_jam'],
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
            'flag_missing_checkout' => ! empty($data['check_in_at']) && empty($data['check_out_at']),
            'edited_by' => $request->user()->id,
            'edited_at' => now(),
            'edit_reason' => $data['edit_reason'],
        ]);

        return redirect()->route('admin.reports.detail', array_filter([
            'employee' => $employee,
            'month' => $data['month'] ?? $this->attendanceMonth($request, $attendance),
            'filter' => ($data['filter'] ?? 'semua') !== 'semua' ? $data['filter'] : null,
        ]))->with('status', 'Absensi diperbarui dan perubahannya tercatat.');
    }

    /** Catatan absensi harus milik karyawan di URL dan dalam scope cabang admin. */
    private function ensureAttendanceOfEmployee(Request $request, Employee $employee, Attendance $attendance): void
    {
        abort_unless($attendance->employee_id === $employee->id, 404);
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 404);
    }

    /** Bulan label periode untuk kembali ke detail; dari parameter atau periode tanggal absensi. */
    private function attendanceMonth(Request $request, Attendance $attendance): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? $request->query('month')
            : AttendanceDetailService::periodLabel($attendance->work_date)->format('Y-m');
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
            'id' => $id,
            'submission' => $submission,
            'employee' => $employee,
            'days' => $days,
            'detailFilter' => match ($type) { 'trip' => 'dinas', 'leave' => 'izin', default => 'lembur_jam' },
            'monthLabel' => $monthLabel->format('Y-m'),
            'backMonth' => $backMonth,
        ]);
    }

    /** Hapus tanggal dari pengajuan leave (hanya tanggal pertama atau terakhir). */
    public function removeDate(Request $request, string $type, int $id): \Illuminate\Http\RedirectResponse
    {
        // Hanya untuk leave request
        abort_unless($type === 'leave', 404);

        $submission = \App\Models\LeaveRequest::with('employee')->findOrFail($id);
        
        // Validasi permission
        $scope = $this->branchScope($request);
        abort_if($scope && ! $submission->employee->allowedBranches()->contains('id', $scope), 403);

        // Hanya bisa hapus jika approved
        abort_unless($submission->status === 'approved', 403, 'Hanya bisa menghapus tanggal dari pengajuan yang sudah disetujui.');

        $data = $request->validate([
            'date' => ['required', 'date'],
            'new_status' => ['required', 'in:alpha,present,delete'],
            'month' => ['nullable', 'string'],
        ]);

        $dateToRemove = Carbon::parse($data['date']);
        
        // Validasi: harus tanggal pertama atau terakhir
        $isFirst = $dateToRemove->isSameDay($submission->start_date);
        $isLast = $dateToRemove->isSameDay($submission->end_date);
        
        abort_unless($isFirst || $isLast, 400, 'Hanya bisa menghapus tanggal di awal atau akhir periode.');

        // Validasi: minimal harus sisa 1 hari
        $totalDays = $submission->start_date->diffInDays($submission->end_date) + 1;
        abort_if($totalDays <= 1, 400, 'Tidak bisa menghapus tanggal terakhir. Gunakan hapus pengajuan jika ingin menghapus semua.');

        // Update periode
        if ($isFirst) {
            $submission->start_date = $submission->start_date->addDay();
        } else {
            $submission->end_date = $submission->end_date->subDay();
        }
        $submission->save();

        // Handle attendance untuk tanggal yang dihapus
        $attendance = \App\Models\Attendance::where('employee_id', $submission->employee_id)
            ->whereDate('work_date', $dateToRemove)
            ->first();

        if ($data['new_status'] === 'delete') {
            // Hapus attendance
            if ($attendance) {
                $attendance->delete();
            }
        } elseif ($data['new_status'] === 'alpha') {
            // Tidak ada attendance = alpha (tidak perlu buat record)
            if ($attendance) {
                $attendance->delete();
            }
        } elseif ($data['new_status'] === 'present') {
            // Jika ada attendance, biarkan. Jika tidak ada, tidak usah buat (admin bisa buat manual)
            // Tidak perlu action
        }

        $backMonth = $data['month'] ?? AttendanceDetailService::periodLabel($dateToRemove)->format('Y-m');

        return redirect()
            ->route('admin.reports.submission', ['type' => $type, 'id' => $id, 'month' => $backMonth])
            ->with('success', 'Tanggal '.$dateToRemove->translatedFormat('d M Y').' berhasil dihapus dari pengajuan.');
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
