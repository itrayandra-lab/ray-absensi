<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\BusinessTrip;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Services\AttendanceDetailService;
use App\Services\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Pengajuan dari karyawan: koreksi absen, dinas luar kota, dan izin/cuti/sakit. */
class SubmissionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('home')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }

        // Diisi otomatis dari tombol "Ajukan koreksi" di riwayat atau notifikasi
        $prefill = [
            'tanggal' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('tanggal')) ? $request->query('tanggal') : null,
            'tipe' => in_array($request->query('tipe'), ['check_in', 'check_out', 'both'], true) ? $request->query('tipe') : null,
        ];

        return view('pengajuan.index', [
            'employee' => $employee,
            'overtimes' => OvertimeRequest::where('employee_id', $employee->id)->latest('work_date')->limit(20)->get(),
            'leaveQuota' => (int) config('attendance.leave_quota_days'),
            'leaveRemaining' => app(LeaveBalanceService::class)->remaining($employee, now()->year),
            'prefill' => $prefill,
            'corrections' => AttendanceCorrection::where('employee_id', $employee->id)->latest('work_date')->limit(20)->get(),
            'trips' => BusinessTrip::where('employee_id', $employee->id)->latest('start_date')->limit(20)->get(),
            'leaves' => LeaveRequest::where('employee_id', $employee->id)->latest('start_date')->limit(20)->get(),
            'minDate' => now()->subMonths(config('attendance.submission_back_months'))->toDateString(),
            'leaveTypes' => LeaveRequest::TYPES,
        ]);
    }

    public function showCorrection(Request $request, AttendanceCorrection $correction): View
    {
        $employee = $this->employeeOrFail($request);
        // 404 juga untuk pengajuan milik orang lain, supaya id tidak bisa ditebak
        abort_unless($correction->employee_id === $employee->id, 404);

        $recorded = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $correction->work_date->toDateString())
            ->first();

        return view('pengajuan.koreksi-show', [
            'correction' => $correction,
            'recorded' => $recorded,
        ]);
    }

    /** Detail satu pengajuan milik sendiri (dinas/izin-cuti/lembur) dari baris riwayat. */
    public function showSubmission(Request $request, string $type, int $id, AttendanceDetailService $detail): View
    {
        $employee = $this->employeeOrFail($request);
        $models = [
            'trip' => BusinessTrip::class,
            'leave' => LeaveRequest::class,
            'overtime' => OvertimeRequest::class,
        ];
        abort_unless(isset($models[$type]), 404);

        $submission = $models[$type]::with(['employee', 'reviewer'])->findOrFail($id);
        // 404 juga untuk pengajuan milik orang lain, supaya id tidak bisa ditebak
        abort_unless($submission->employee_id === $employee->id, 404);

        $rangeStart = $type === 'overtime' ? $submission->work_date : $submission->start_date;
        $rangeEnd = $type === 'overtime' ? $submission->work_date : $submission->end_date;
        $days = array_reverse($detail->build($employee, $rangeStart->copy()->startOfDay(), 'semua', $rangeEnd->copy()->endOfDay())['days']);

        $backMonth = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month') : AttendanceDetailService::periodLabel($rangeStart)->format('Y-m');

        return view('admin.reports.submission', [
            'type' => $type,
            'submission' => $submission,
            'employee' => $employee,
            'days' => $days,
            'detailFilter' => match ($type) { 'trip' => 'dinas', 'leave' => 'izin', default => 'lembur_jam' },
            'monthLabel' => $backMonth,
            'backMonth' => $backMonth,
            'ownBackUrl' => route('riwayat.index', ['month' => $backMonth, 'filter' => 'semua']),
        ]);
    }

    public function storeCorrection(Request $request): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);
        $minDate = now()->subMonths(config('attendance.submission_back_months'))->startOfDay();

        $data = $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$minDate->toDateString()],
            'type' => ['required', 'in:check_in,check_out,both'],
            'claimed_check_in' => ['nullable', 'date_format:H:i', 'required_if:type,check_in,both'],
            'claimed_check_out' => ['nullable', 'date_format:H:i', 'required_if:type,check_out,both'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ], [
            'work_date.after_or_equal' => "Pengajuan hanya bisa untuk tanggal dalam sebulan terakhir, sampai hari ini.",
            'work_date.before' => 'Absen hari ini tidak perlu diajukan, lakukan absen biasa.',
        ]);

        AttendanceCorrection::create([
            'employee_id' => $employee->id,
            'work_date' => $data['work_date'],
            'type' => $data['type'],
            'claimed_check_in' => $data['claimed_check_in'] ?? null,
            'claimed_check_out' => $data['claimed_check_out'] ?? null,
            'reason' => $data['reason'],
            'attachment_path' => $request->file('attachment')?->store('submissions/corrections', 'public'),
        ]);

        return redirect()->route('pengajuan.index', ['jenis' => 'koreksi'])->with('status', 'Pengajuan absen dikirim. Menunggu persetujuan.');
    }

    public function storeTrip(Request $request): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:'.now()->subMonths(config('attendance.submission_back_months'))->toDateString()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'destination' => ['required', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        BusinessTrip::create(array_merge($data, ['employee_id' => $employee->id]));

        return redirect()->route('pengajuan.index', ['jenis' => 'dinas'])->with('status', 'Pengajuan dinas dikirim. Selama dinas disetujui, absen tidak dibatasi radius.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(LeaveRequest::TYPES))],
            'start_date' => ['required', 'date', 'after_or_equal:'.now()->subMonths(config('attendance.submission_back_months'))->toDateString()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        // Cuti mengurangi saldo tahunan. Izin dan sakit tidak.
        if ($data['type'] === 'cuti') {
            $start = Carbon::parse($data['start_date']);
            $requested = app(LeaveBalanceService::class)->countDays($employee, $start, Carbon::parse($data['end_date']));
            $remaining = app(LeaveBalanceService::class)->remaining($employee, $start->year);

            if ($requested > $remaining) {
                return back()->withInput()->withErrors(['end_date' => "Sisa cuti Anda {$remaining} hari, pengajuan ini {$requested} hari kerja."]);
            }
        }

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'type' => $data['type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'] ?? null,
            'attachment_path' => $request->file('attachment')?->store('submissions/leaves', 'public'),
        ]);

        return redirect()->route('pengajuan.index', ['jenis' => 'cuti'])->with('status', 'Pengajuan '.LeaveRequest::TYPES[$data['type']].' dikirim. Menunggu persetujuan.');
    }

    public function storeOvertime(Request $request): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);
        $minDate = now()->subMonths(config('attendance.submission_back_months'))->toDateString();

        $data = $request->validate([
            'work_date' => ['required', 'date', 'after_or_equal:'.$minDate, 'before_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $minutes = $this->minutesBetween($data['start_time'], $data['end_time']);
        if ($minutes <= 0) {
            return back()->withInput()->withErrors(['end_time' => 'Jam selesai harus setelah jam mulai. Lembur yang melewati tengah malam belum didukung.']);
        }

        OvertimeRequest::create([
            'employee_id' => $employee->id,
            'work_date' => $data['work_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'hours' => round($minutes / 60, 2),
            'reason' => $data['reason'],
        ]);

        return redirect()->route('pengajuan.index', ['jenis' => 'lembur'])->with('status', 'Pengajuan lembur dikirim. Menunggu persetujuan.');
    }

    private function minutesBetween(string $start, string $end): int
    {
        [$sh, $sm] = array_map('intval', explode(':', $start));
        [$eh, $em] = array_map('intval', explode(':', $end));

        return ($eh * 60 + $em) - ($sh * 60 + $sm);
    }

    private function employeeOrFail(Request $request)
    {
        $employee = $request->user()->employee;
        abort_if(! $employee, 403, 'Akun Anda belum terhubung ke data karyawan.');

        return $employee;
    }
}
