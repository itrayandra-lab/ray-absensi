<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Services\AttendanceDetailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kalender: kehadiran pribadi per hari, ulang tahun karyawan, dan siapa saja yang hadir atau tidak hadir
 * pada tanggal yang dipilih. Semua user yang punya kalender.view bisa melihat daftar ini (nama dan status saja).
 */
class KalenderController extends Controller
{
    public function index(Request $request, AttendanceDetailService $detail): View
    {
        $user = $request->user();
        $employee = $user->employee;

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : now()->startOfMonth();

        // Tanggal yang dipilih harus di bulan yang sama; default hari ini (jika bulan ini)
        $requested = $request->query('date');
        $selectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $requested) && Carbon::parse($requested)->isSameMonth($month)
            ? Carbon::parse($requested)->startOfDay()
            : ($month->isSameMonth(now()) ? now()->startOfDay() : null);

        // Kehadiran pribadi (hanya untuk karyawan)
        $days = collect();
        $summary = null;
        if ($employee) {
            $result = $detail->build($employee, $month, 'semua', $month->copy()->endOfMonth());
            $days = collect($result['days'])->keyBy(fn ($d) => $d['date']->toDateString());
            $summary = $result['summary'];
        }

        // Semua user bisa melihat nama, perusahaan, dan status karyawan aktif (hadir, tidak hadir, ulang tahun)
        $scoped = Employee::query()->where('status', 'Active')->with(['workSchedule.days', 'company']);

        $birthdays = $selectedDate
            ? (clone $scoped)->whereMonth('birth_date', $selectedDate->month)->whereDay('birth_date', $selectedDate->day)
                ->orderBy('name')->get()
                ->map(fn (Employee $e) => ['name' => $e->name, 'company' => $e->company?->nama, 'status' => 'ulang_tahun'])
                ->values()
            : collect();

        $roster = $selectedDate ? $this->roster($scoped, $selectedDate) : null;

        return view('kalender.index', [
            'month' => $month,
            'days' => $days,
            'summary' => $summary,
            'selectedDate' => $selectedDate,
            'selected' => $selectedDate ? $days->get($selectedDate->toDateString()) : null,
            'birthdays' => $birthdays,
            'roster' => $roster,
            'prevMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'isCurrentMonth' => $month->isSameMonth(now()),
            'hasEmployee' => (bool) $employee,
        ]);
    }

    /**
     * Daftar karyawan per kelompok pada satu tanggal.
     * hadir: hadir, terlambat, dinas. tidak_hadir: izin/cuti/sakit dan tidak hadir.
     * Hari libur dan hari sebelum tanggal ini tidak dihitung "tidak hadir".
     *
     * @return array{hadir: list<array{name: string, company: ?string, status: string}>, tidak_hadir: list<array{name: string, company: ?string, status: string}>, libur: bool}
     */
    private function roster(Builder $scoped, Carbon $date): array
    {
        $employees = (clone $scoped)->get();
        $ids = $employees->pluck('id');

        $attendances = Attendance::whereIn('employee_id', $ids)->whereDate('work_date', $date->toDateString())->get()->keyBy('employee_id');
        $leaves = LeaveRequest::whereIn('employee_id', $ids)->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())
            ->pluck('employee_id')->flip();
        $trips = BusinessTrip::whereIn('employee_id', $ids)->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())
            ->pluck('employee_id')->flip();
        $holidays = Holiday::whereDate('date', $date->toDateString())->get();

        $group = ['hadir' => 'hadir', 'terlambat' => 'hadir', 'dinas' => 'hadir', 'izin' => 'tidak_hadir', 'tidak_hadir' => 'tidak_hadir'];
        $roster = ['hadir' => [], 'tidak_hadir' => []];
        $isPast = $date->lte(now()->startOfDay());

        foreach ($employees as $employee) {
            $attendance = $attendances->get($employee->id);
            $libur = $holidays->contains(fn ($h) => $h->branch_id === null || $h->branch_id === $employee->branch_id);

            if ($attendance && $attendance->status === Attendance::STATUS_DINAS) {
                $key = 'dinas';
            } elseif ($attendance && $attendance->check_in_at) {
                $key = $attendance->status === Attendance::STATUS_LATE ? 'terlambat' : 'hadir';
            } elseif ($leaves->has($employee->id)) {
                $key = 'izin';
            } elseif ($trips->has($employee->id)) {
                $key = 'dinas';
            } elseif ($isPast && ! $libur && $employee->workSchedule?->isWorkDay($date->isoWeekday())) {
                $key = 'tidak_hadir';
            } else {
                continue;
            }

            $roster[$group[$key]][] = ['name' => $employee->name, 'company' => $employee->company?->nama, 'status' => $key];
        }

        foreach ($roster as $name => $items) {
            usort($items, fn ($a, $b) => strcmp($a['name'], $b['name']));
            $roster[$name] = $items;
        }

        $roster['libur'] = $holidays->isNotEmpty();

        return $roster;
    }
}
