<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Halaman absen karyawan (dibuka di browser HP, memakai GPS dan kamera). */
class AttendanceController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('home')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }
        if ($blocked = $this->blockedReason($employee)) {
            return redirect()->route('home')->with('error', $blocked);
        }

        $today = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', now()->toDateString())
            ->first();

        return view('absen.show', compact('employee', 'today'));
    }

    public function checkIn(Request $request, AttendanceService $service): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);
        $data = $this->validatedPunch($request);

        $photo = $this->storePhoto($request);
        $attendance = $service->checkIn($employee, $data['latitude'], $data['longitude'], $photo);
        $request->session()->forget(AttendanceFlowController::SESSION_KEY);

        return redirect()->route('home')->with('status', $this->message($attendance, 'Work On'));
    }

    public function checkOut(Request $request, AttendanceService $service): RedirectResponse
    {
        $employee = $this->employeeOrFail($request);
        $data = $this->validatedPunch($request);

        $photo = $this->storePhoto($request);
        $attendance = $service->checkOut($employee, $data['latitude'], $data['longitude'], $photo);
        $request->session()->forget(AttendanceFlowController::SESSION_KEY);

        return redirect()->route('home')->with('status', $this->message($attendance, 'Work Off'));
    }

    private function employeeOrFail(Request $request)
    {
        $employee = $request->user()->employee;
        abort_if(! $employee, 403, 'Akun Anda belum terhubung ke data karyawan.');
        abort_if((bool) $this->blockedReason($employee), 403, $this->blockedReason($employee));

        return $employee;
    }

    /** Alasan karyawan belum boleh absen, null jika boleh. */
    private function blockedReason($employee): ?string
    {
        if ($employee->status !== \App\Models\Employee::STATUS_ACTIVE) {
            return 'Status karyawan Anda '.__('humora.status.employee.'.$employee->status).', sehingga belum bisa absen. Hubungi HR.';
        }
        if (! $employee->isEnrolled()) {
            return 'Cabang absen dan jam kerja Anda belum diatur. Hubungi HR.';
        }

        return null;
    }

    private function validatedPunch(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            // Hanya hasil jepretan kamera (JPEG dari browser), bukan file dari galeri
            'photo' => ['required', 'file', 'mimes:jpeg,jpg', 'max:5120'],
        ], [
            'latitude.required' => 'Lokasi GPS belum terbaca. Izinkan akses lokasi lalu coba lagi.',
            'longitude.required' => 'Lokasi GPS belum terbaca. Izinkan akses lokasi lalu coba lagi.',
            'photo.required' => 'Foto selfie wajib diambil.',
        ]);
    }

    private function storePhoto(Request $request): string
    {
        return $request->file('photo')->store('attendance-photos/'.now()->format('Y-m'), 'public');
    }

    private function message(Attendance $attendance, string $label): string
    {
        $detail = $label === 'Work On' ? 'Absensi masuk Anda telah tercatat.' : 'Absensi pulang Anda telah tercatat.';
        $text = $label.' berhasil! '.$detail.' Status: '.__('humora.status.attendance.'.($attendance->status === Attendance::STATUS_LATE ? 'late' : 'on_time')).'.';
        if ($attendance->approval_status === Attendance::APPROVAL_PENDING) {
            $text .= ' Absensi Anda menunggu persetujuan HR: '.$attendance->approval_note;
        }

        return $text;
    }
}
