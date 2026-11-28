<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BusinessTrip;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Rekapan absensi pribadi karyawan per bulan (menu Attendance). */
class AttendanceHistoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $today = now()->startOfDay();
        $last = $end->lt($today) ? $end : $today;

        $records = Attendance::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn ($a) => $a->work_date->toDateString());

        $holidays = Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->forBranch($employee->homeBranch()?->id)
            ->get()
            ->keyBy(fn ($h) => $h->date->toDateString());

        $trips = BusinessTrip::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get();

        $leaves = LeaveRequest::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get();

        $schedule = $employee->workSchedule;
        $days = [];
        $summary = ['hadir' => 0, 'terlambat' => 0, 'dinas' => 0, 'izin' => 0, 'alpha' => 0];

        // Terbaru di atas
        for ($d = $last->copy(); $d->gte($start); $d->subDay()) {
            $key = $d->toDateString();
            $record = $records->get($key);
            $holiday = $holidays->get($key);
            $rule = $schedule?->dayRule($d->dayOfWeekIso);
            $trip = $trips->first(fn ($t) => $t->coversDate($d));
            $leave = $leaves->first(fn ($l) => $l->coversDate($d));

            [$label, $tone] = match (true) {
                (bool) $record?->check_in_at && $record->status === Attendance::STATUS_LATE => ['Terlambat', 'amber'],
                (bool) $record?->check_in_at && $record->status === Attendance::STATUS_DINAS => ['Dinas', 'sky'],
                (bool) $record?->check_in_at => ['Tepat waktu', 'emerald'],
                (bool) $holiday => ['Libur · '.$holiday->name, 'slate'],
                (bool) $trip => ['Dinas', 'sky'],
                (bool) $leave => [LeaveRequest::TYPES[$leave->type] ?? 'Izin', 'violet'],
                ! $rule => ['Libur', 'slate'],
                $d->isSameDay($today) => ['Belum absen', 'amber'],
                default => ['Alpha', 'rose'],
            };

            if ($record?->check_in_at) {
                $summary['hadir']++;
                if ($record->status === Attendance::STATUS_LATE) {
                    $summary['terlambat']++;
                }
                if ($record->status === Attendance::STATUS_DINAS) {
                    $summary['dinas']++;
                }
            } elseif ($trip) {
                $summary['dinas']++;
            } elseif ($leave) {
                $summary['izin']++;
            } elseif ($rule && ! $holiday && ! $d->isSameDay($today)) {
                $summary['alpha']++;
            }

            $days[] = [
                'date' => $d->copy(),
                'label' => $label,
                'tone' => $tone,
                'in' => $record?->check_in_at?->format('H:i'),
                'out' => $record?->check_out_at?->format('H:i'),
                'pending' => $record?->approval_status === Attendance::APPROVAL_PENDING,
                'hours' => $rule ? substr($rule->start_time, 0, 5).'–'.substr($rule->end_time, 0, 5) : null,
            ];
        }

        return view('riwayat.index', [
            'employee' => $employee,
            'month' => $start,
            'days' => $days,
            'summary' => $summary,
            'prevMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'isCurrentMonth' => $start->isSameMonth($today),
        ]);
    }
}
