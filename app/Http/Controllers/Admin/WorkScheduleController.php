<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\WorkSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            WorkSchedule::with('days')->withCount('employees')->orderBy('name'),
            $request,
            ['name']
        );

        return view('admin.work-schedules.index', [
            'schedules' => ListQuery::paginate($query, $request),
        ]);
    }

    public function create(): View
    {
        // Default: Senin–Jumat 08:00–17:00
        $schedule = new WorkSchedule(['late_tolerance_minutes' => 0]);

        return view('admin.work-schedules.form', [
            'schedule' => $schedule,
            'hours' => $this->defaultHours(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $schedule = WorkSchedule::create([
                'name' => $data['name'],
                'late_tolerance_minutes' => $data['late_tolerance_minutes'],
            ]);
            $schedule->syncDays($data['days']);
        });

        return redirect()->route('admin.work-schedules.index')->with('status', 'Template jam kerja ditambahkan.');
    }

    public function edit(WorkSchedule $workSchedule): View
    {
        $workSchedule->load('days');

        return view('admin.work-schedules.form', [
            'schedule' => $workSchedule,
            'hours' => $this->hoursFromModel($workSchedule),
        ]);
    }

    public function update(Request $request, WorkSchedule $workSchedule): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $workSchedule) {
            $workSchedule->update([
                'name' => $data['name'],
                'late_tolerance_minutes' => $data['late_tolerance_minutes'],
            ]);
            $workSchedule->syncDays($data['days']);
        });

        return redirect()->route('admin.work-schedules.index')->with('status', 'Template jam kerja diperbarui. Berlaku untuk semua karyawan yang memakainya.');
    }

    public function destroy(WorkSchedule $workSchedule): RedirectResponse
    {
        if ($workSchedule->employees()->exists()) {
            return back()->with('error', 'Template ini masih dipakai karyawan.');
        }
        $workSchedule->delete();

        return redirect()->route('admin.work-schedules.index')->with('status', 'Template dihapus.');
    }

    /** Jam per hari dari model, dipakai untuk mengisi form edit. */
    private function hoursFromModel(WorkSchedule $schedule): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $rule = $schedule->days->firstWhere('day_of_week', $day);
            $hours[$day] = [
                'active' => (bool) $rule,
                'start' => $rule ? substr($rule->start_time, 0, 5) : '08:00',
                'end' => $rule ? substr($rule->end_time, 0, 5) : '17:00',
            ];
        }

        return $hours;
    }

    private function defaultHours(): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $hours[$day] = ['active' => $day <= 5, 'start' => '08:00', 'end' => '17:00'];
        }

        return $hours;
    }

    /** @return array{name:string, late_tolerance_minutes:int, days: array<int, array{start:string,end:string}>} */
    private function validated(Request $request): array
    {
        $input = $request->input('days', []);

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,180'],
            'days' => ['required', 'array', function (string $attribute, $value, $fail) {
                $active = collect($value)->filter(fn ($d) => ! empty($d['active']));
                if ($active->isEmpty()) {
                    $fail('Pilih minimal satu hari kerja.');
                }
            }],
        ];

        // Hari yang dicentang wajib punya jam masuk dan pulang yang valid
        foreach (range(1, 7) as $day) {
            if (! empty($input[$day]['active'])) {
                $rules["days.$day.start"] = ['required', 'date_format:H:i'];
                $rules["days.$day.end"] = ['required', 'date_format:H:i', "after:days.$day.start"];
            }
        }

        $data = $request->validate($rules, [
            'days.*.end.after' => 'Jam pulang harus setelah jam masuk.',
        ]);

        $days = [];
        foreach (range(1, 7) as $day) {
            if (! empty($input[$day]['active'])) {
                $days[$day] = ['start' => $data['days'][$day]['start'], 'end' => $data['days'][$day]['end']];
            }
        }

        return [
            'name' => $data['name'],
            'late_tolerance_minutes' => (int) $data['late_tolerance_minutes'],
            'days' => $days,
        ];
    }
}
