<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Task;
use App\Models\LeaveRequest;
use App\Models\Worklog;
use App\Services\AttendanceDetailService;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Ruang Kerja: Jurnal Kerja, Tugas, Tim, dan Organisasi. Tiap fitur punya permission sendiri (rute). */
class WorkspaceController extends Controller
{
    private function me(Request $request): Employee
    {
        return $request->user()->employee ?? abort(403, 'Akun belum terhubung ke data karyawan.');
    }

    /** Kalender Jurnal Kerja per periode absen (cut-off payroll): tanda per hari dan jurnal tanggal terpilih. */
    public function worklog(Request $request, AttendanceDetailService $detail): View
    {
        $me = $this->me($request);
        $today = today();
        $current = AttendanceDetailService::periodLabel($today);
        $label = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('period'))
            ? Carbon::createFromFormat('Y-m', $request->query('period'))->startOfMonth()
            : $current;
        $label = $label->gt($current) ? $current : $label; // periode depan belum ada isinya
        [$start, $end] = AttendanceDetailService::period($label);

        $rows = collect($detail->build($me, $start, 'semua', $end)['days'])->keyBy(fn ($d) => $d['date']->toDateString());
        $logs = $me->worklogs()->whereDate('work_date', '>=', $start->toDateString())->whereDate('work_date', '<=', $end->toDateString())
            ->get()->keyBy(fn ($l) => $l->work_date->toDateString());

        // done: sudah diisi, leave: cuti/sakit disetujui, off: libur, empty: belum diisi, null: belum waktunya (tidak aktif)
        $cells = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $row = $rows->get($key);
            $cells[$key] = [
                'date' => $d->copy(),
                'marker' => match (true) {
                    $d->gt($today) => null,
                    $logs->has($key) => 'done',
                    in_array($row['leave_type'] ?? null, ['cuti', 'sakit'], true) => 'leave',
                    str_starts_with($row['kehadiran'] ?? '', 'Libur') => 'off',
                    default => 'empty',
                },
            ];
        }

        $requested = (string) $request->query('date');
        $selected = isset($cells[$requested]) && $cells[$requested]['marker'] !== null
            ? $requested
            : (isset($cells[$today->toDateString()]) ? $today->toDateString() : ($end->lte($today) ? $end->toDateString() : $start->toDateString()));

        return view('workspace.worklog', [
            'label' => $label, 'start' => $start, 'end' => $end,
            'prev' => $label->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $label->lt($current) ? $label->copy()->addMonthNoOverflow()->format('Y-m') : null,
            'cells' => $cells, 'selected' => $selected, 'today' => $today,
            'log' => $logs->get($selected), 'day' => $rows->get($selected),
            'marker' => $cells[$selected]['marker'],
        ]);
    }

    public function storeWorklog(Request $request): RedirectResponse
    {
        $me = $this->me($request);
        $data = $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'activity' => ['required', 'string', 'max:3000'],
            'result' => ['nullable', 'string', 'max:3000'],
            'issue' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $onLeave = LeaveRequest::where('employee_id', $me->id)->where('status', 'approved')->whereIn('type', ['cuti', 'sakit'])
            ->whereDate('start_date', '<=', $data['work_date'])->whereDate('end_date', '>=', $data['work_date'])->exists();
        abort_if($onLeave, 422, 'Tanggal ini cuti atau sakit, jurnal tidak perlu diisi.');

        // Satu jurnal per hari: tanggal yang sama memperbarui isinya, jadi butuh izin edit, bukan create
        $log = Worklog::where('employee_id', $me->id)->whereDate('work_date', $data['work_date'])->first();
        abort_unless($request->user()->can($log ? 'workspace.worklog.edit' : 'workspace.worklog.create'), 403);
        ($log ?? new Worklog(['employee_id' => $me->id]))->fill($data)->save();

        return redirect()->route('workspace.worklog', ['period' => AttendanceDetailService::periodLabel(Carbon::parse($data['work_date']))->format('Y-m'), 'date' => $data['work_date']])->with('status', 'Jurnal kerja disimpan.');
    }

    public function showWorklog(Request $request, Worklog $worklog): View
    {
        abort_unless($worklog->employee_id === $this->me($request)->id, 403);

        return view('workspace.worklog-show', compact('worklog'));
    }

    public function destroyWorklog(Request $request, Worklog $worklog): RedirectResponse
    {
        abort_unless($worklog->employee_id === $this->me($request)->id, 403);
        $worklog->delete();

        return redirect()->route('workspace.worklog')->with('status', 'Jurnal dihapus.');
    }

    public function showTask(Request $request, Task $task): View
    {
        $me = $this->me($request);
        abort_unless(in_array($me->id, [$task->assigned_by, $task->assigned_to], true), 403);

        return view('workspace.task-show', ['task' => $task->load(['assigner:id,name', 'assignee:id,name', 'parent:id,title', 'subtasks.assignee:id,name'])]);
    }

    public function tasks(Request $request): View
    {
        $me = $this->me($request);
        $with = ['assigner:id,name', 'assignee:id,name', 'parent:id,title'];

        return view('workspace.tasks', [
            'mine' => Task::with($with)->where('assigned_to', $me->id)->orderByRaw("status = 'done'")->orderBy('due_date')->get(),
            'given' => Task::with($with)->where('assigned_by', $me->id)->latest()->get(),
            'assignable' => $me->subordinates()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $me = $this->me($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            // Hanya boleh ke bawahan (langsung maupun tidak langsung)
            'assigned_to' => ['required', Rule::in($me->subordinates()->pluck('id')->all())],
            'due_date' => ['nullable', 'date'],
            // Sub-tugas dari tugas yang diterima sendiri
            'parent_id' => ['nullable', Rule::in(Task::where('assigned_to', $me->id)->pluck('id')->all())],
        ]);
        Task::create($data + ['assigned_by' => $me->id]);

        return back()->with('status', 'Tugas diberikan.');
    }

    public function updateTask(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->assigned_to === $this->me($request)->id, 403);
        $task->update($request->validate(['status' => ['required', Rule::in(array_keys(Task::STATUSES))]]));

        return back()->with('status', 'Status tugas diperbarui.');
    }

    public function destroyTask(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->assigned_by === $this->me($request)->id, 403);
        $task->delete();

        return back()->with('status', 'Tugas dihapus.');
    }

    /** Organisasi versi karyawan: hanya jabatan sendiri, atasan, dan bawahan. */
    public function organization(Request $request): View
    {
        $me = $this->me($request);
        $position = $me->position?->load('parent');

        return view('workspace.organization', [
            'position' => $position,
            'bosses' => $position?->parent_id ? Employee::where('position_id', $position->parent_id)->where('status', Employee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']) : collect(),
            'team' => $me->subordinates()->with('position:id,name')->orderBy('name')->get(['id', 'name', 'position_id']),
        ]);
    }
}
