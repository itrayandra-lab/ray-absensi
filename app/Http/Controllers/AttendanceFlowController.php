<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Alur absen dari Home: (1) cek lokasi, (2) foto selfie, lalu kembali ke Home.
 * Lokasi yang sudah lolos disimpan di session sebentar, dan halaman foto hanya bisa dibuka setelah itu.
 */
class AttendanceFlowController extends Controller
{
    public const SESSION_KEY = 'absen_lokasi';

    private const JENIS = ['check_in', 'check_out'];
    private const MINUTES_VALID = 10;

    public function locate(Request $request, string $jenis): View|RedirectResponse
    {
        $guard = $this->guard($request, $jenis);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }

        return view('absen.lokasi', ['jenis' => $jenis, 'label' => $this->label($jenis)]);
    }

    public function verify(Request $request, string $jenis, AttendanceService $service): RedirectResponse
    {
        $employee = $this->guard($request, $jenis);
        if ($employee instanceof RedirectResponse) {
            return $employee;
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $service->verifyLocation($employee, (float) $data['latitude'], (float) $data['longitude']);
        if (! $result['ok']) {
            return redirect()->route('absen.lokasi.gagal')->with('gagal', ['jenis' => $jenis, 'alasan' => $result['alasan']]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'jenis' => $jenis,
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'sampai' => now()->addMinutes(self::MINUTES_VALID)->timestamp,
        ]);

        return redirect()->route('absen.foto', $jenis);
    }

    public function failed(Request $request): View|RedirectResponse
    {
        $gagal = session('gagal');

        // GPS tidak terbaca di browser: halaman cek lokasi mengarahkan ke sini dengan ?alasan=gps
        if (! $gagal && $request->query('alasan') === 'gps') {
            $gagal = ['jenis' => $request->query('jenis'), 'alasan' => 'gps'];
        }
        if (! $gagal || ! in_array($gagal['jenis'] ?? null, self::JENIS, true)) {
            return redirect()->route('home');
        }

        return view('absen.lokasi-gagal', ['gagal' => $gagal, 'label' => $this->label($gagal['jenis'])]);
    }

    public function photo(Request $request, string $jenis): View|RedirectResponse
    {
        $guard = $this->guard($request, $jenis);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }

        $verified = $request->session()->get(self::SESSION_KEY);
        if (! $verified || $verified['jenis'] !== $jenis || $verified['sampai'] < now()->timestamp) {
            return redirect()->route('absen.lokasi', $jenis)->with('error', 'Cek lokasi dulu sebelum mengambil foto.');
        }

        return view('absen.foto', [
            'jenis' => $jenis,
            'label' => $this->label($jenis),
            'latitude' => $verified['latitude'],
            'longitude' => $verified['longitude'],
            'action' => $jenis === 'check_in' ? 'absen.check-in' : 'absen.check-out',
        ]);
    }

    /** Karyawan harus aktif, sudah siap absen, dan belum melewati tahap jenis absen ini. */
    private function guard(Request $request, string $jenis): Employee|RedirectResponse
    {
        abort_unless(in_array($jenis, self::JENIS, true), 404);

        $employee = $request->user()->employee;
        if (! $employee || $employee->status !== Employee::STATUS_ACTIVE || ! $employee->isEnrolled()) {
            return redirect()->route('home')->with('error', 'Anda belum bisa absen. Cek status, cabang absen, dan jam kerja Anda, atau hubungi HR.');
        }

        $today = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', now()->toDateString())
            ->first();

        if ($jenis === 'check_in' && $today?->check_in_at) {
            return redirect()->route('home')->with('error', 'Anda sudah Work On hari ini.');
        }
        if ($jenis === 'check_in' && $today?->check_out_at) {
            return redirect()->route('home')->with('error', 'Work On sudah lewat. Ajukan jam masuk lewat pengajuan absen.');
        }
        if ($jenis === 'check_out' && $today?->check_out_at) {
            return redirect()->route('home')->with('error', 'Anda sudah Work Off hari ini.');
        }

        return $employee;
    }

    private function label(string $jenis): string
    {
        return $jenis === 'check_in' ? __('humora.work_on') : __('humora.work_off');
    }
}
