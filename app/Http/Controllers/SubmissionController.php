<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrection;
use App\Models\BusinessTrip;
use App\Models\LeaveRequest;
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
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }

        return view('pengajuan.index', [
            'employee' => $employee,
            'corrections' => AttendanceCorrection::where('employee_id', $employee->id)->latest('work_date')->limit(20)->get(),
            'trips' => BusinessTrip::where('employee_id', $employee->id)->latest('start_date')->limit(20)->get(),
            'leaves' => LeaveRequest::where('employee_id', $employee->id)->latest('start_date')->limit(20)->get(),
            'minDate' => now()->subMonths(config('attendance.submission_back_months'))->toDateString(),
            'leaveTypes' => LeaveRequest::TYPES,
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
            'work_date.before' => 'Koreksi untuk hari ini tidak perlu diajukan, lakukan absen biasa.',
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

        return redirect()->route('pengajuan.index', ['jenis' => 'koreksi'])->with('status', 'Pengajuan koreksi absen dikirim. Menunggu persetujuan.');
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

    private function employeeOrFail(Request $request)
    {
        $employee = $request->user()->employee;
        abort_if(! $employee, 403, 'Akun Anda belum terhubung ke data karyawan.');

        return $employee;
    }
}
