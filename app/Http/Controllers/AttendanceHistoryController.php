<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceLock;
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
    /** absen: hanya hari yang ada jam masuk/pulang (default). tanpa: hari tanpa absen. semua: semua hari. */
    private const FILTERS = [
        'absen' => 'Hari absen',
        'tanpa' => 'Alpa',
        'semua' => 'Semua hari',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('home')->with('error', 'Akun Anda belum terhubung ke data karyawan.');
        }

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'absen';

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $today = now()->startOfDay();
        $last = $end->lt($today) ? $end : $today;

        $records = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn ($a) => $a->work_date->toDateString());

        $holidays = Holiday::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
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
        $summary = ['hadir' => 0, 'terlambat' => 0, 'dinas' => 0, 'izin' => 0, 'tanpa' => 0];

        $submissionMin = now()->subMonths(config('attendance.submission_back_months'))->startOfDay();

        // Terbaru di atas
        for ($d = $last->copy(); $d->gte($start); $d->subDay()) {
            $key = $d->toDateString();
            $record = $records->get($key);
            $holiday = $holidays->get($key);
            $rule = $schedule?->dayRule($d->dayOfWeekIso);
            $trip = $trips->first(fn ($t) => $t->coversDate($d));
            $leave = $leaves->first(fn ($l) => $l->coversDate($d));
            $hasPunch = (bool) ($record?->check_in_at || $record?->check_out_at);

            [$label, $tone] = match (true) {
                $hasPunch && $record->status === Attendance::STATUS_LATE => ['Terlambat', 'amber'],
                $hasPunch && $record->status === Attendance::STATUS_DINAS => ['Dinas', 'sky'],
                $hasPunch => ['Tepat waktu', 'emerald'],
                (bool) $holiday => ['Libur · '.$holiday->name, 'slate'],
                (bool) $trip => ['Dinas', 'sky'],
                (bool) $leave => [LeaveRequest::TYPES[$leave->type] ?? 'Izin', 'violet'],
                ! $rule => ['Libur', 'slate'],
                $d->isSameDay($today) => ['Belum absen', 'amber'],
                default => ['Alpa', 'rose'],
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
                $summary['tanpa']++;
            }

            $isNoPunch = ! $hasPunch && ! $holiday && ! $trip && ! $leave && $rule && ! $d->isSameDay($today);

            // Tipe koreksi yang ditawarkan untuk hari yang lewat dan belum lengkap (masih dalam batas pengajuan, belum terkunci)
            $fixType = match (true) {
                $d->isSameDay($today) || $d->lt($submissionMin) || AttendanceLock::blocks($d) => null,
                $isNoPunch => 'both',
                $hasPunch && ! $record->check_in_at => 'check_in',
                $hasPunch && ! $record->check_out_at => 'check_out',
                default => null,
            };

            $row = [
                'fixType' => $fixType,
                'date' => $d->copy(),
                'label' => $label,
                'tone' => $tone,
                'in' => $record?->check_in_at?->format('H:i'),
                'out' => $record?->check_out_at?->format('H:i'),
                'pending' => $record?->approval_status === Attendance::APPROVAL_PENDING,
                'hours' => $rule ? substr($rule->start_time, 0, 5).'–'.substr($rule->end_time, 0, 5) : null,
                'noPunch' => $isNoPunch,
                'hasPunch' => $hasPunch,
            ];

            $keep = match ($filter) {
                'absen' => $hasPunch,
                'tanpa' => $isNoPunch,
                default => true,
            };
            if ($keep) {
                $days[] = $row;
            }
        }

        return view('riwayat.index', [
            'employee' => $employee,
            'month' => $start,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'days' => $days,
            'summary' => $summary,
            'prevMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'isCurrentMonth' => $start->isSameMonth($today),
        ]);
    }
}
