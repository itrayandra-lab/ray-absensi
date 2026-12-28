<?php

namespace App\Http\Controllers;

use App\Services\AttendanceDetailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Rekapan absensi pribadi karyawan per bulan (menu Attendance). */
class AttendanceHistoryController extends Controller
{
    /** Tab filter di atas daftar: semua status (default), hari absen, tidak hadir. */
    private const FILTERS = [
        'semua' => 'Semua status',
        'absen' => 'Hari absen',
        'tanpa' => 'Tidak Hadir',
    ];

    /** Filter dari kartu ringkasan yang diklik (nama key summary); tab tidak ditambah. */
    private const CARD_FILTERS = ['hadir', 'tepat', 'terlambat', 'dinas', 'izin', 'cuti', 'sakit', 'tanpa', 'libur', 'tidak_masuk', 'tidak_pulang', 'lembur_jam'];

    public function index(Request $request, AttendanceDetailService $detail): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('home')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }

        $filter = in_array($request->query('filter'), [...array_keys(self::FILTERS), ...self::CARD_FILTERS], true) ? $request->query('filter') : 'semua';

        // Periode payroll (26–25), diberi label bulan. Tanpa parameter bulan, pakai periode hari ini.
        $label = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : AttendanceDetailService::periodLabel(now());
        [$periodStart, $periodEnd] = AttendanceDetailService::period($label);
        $result = $detail->build($employee, $periodStart, $filter, $periodEnd);

        return view('riwayat.index', [
            'employee' => $employee,
            'month' => $label,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'days' => $result['days'],
            'summary' => $result['summary'],
            'prevMonth' => $label->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $label->copy()->addMonth()->format('Y-m'),
            'isCurrentMonth' => $label->isSameMonth(AttendanceDetailService::periodLabel(now())),
        ]);
    }
}
