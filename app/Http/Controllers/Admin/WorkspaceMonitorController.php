<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Task;
use App\Models\Worklog;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin memantau Jurnal Kerja dan Tugas semua karyawan (tanpa batas atasan-bawahan). */
class WorkspaceMonitorController extends Controller
{
    private const RANGES = ['today' => 'Hari ini', '7' => '7 hari terakhir', '30' => '30 hari terakhir'];

    public function worklogs(Request $request): View
    {
        $range = $request->query('range');
        $query = Worklog::with('employee.division:id,name')
            ->when($range === 'today', fn ($q) => $q->whereDate('work_date', today()))
            ->when(in_array($range, ['7', '30'], true), fn ($q) => $q->whereDate('work_date', '>=', today()->subDays((int) $range - 1)))
            ->when($request->filled('division'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('division_id', $request->query('division'))))
            ->latest('work_date')->latest('id');

        $query = ListQuery::search($query, $request, ['employee.name', 'activity', 'issue']);

        return view('admin.workspace.worklogs', [
            'items' => ListQuery::paginate($query, $request),
            'divisions' => Division::orderBy('name')->pluck('name', 'id'),
            'ranges' => self::RANGES,
            // Yang belum mengisi hari ini: karyawan aktif yang punya akun
            'missingToday' => Employee::where('status', Employee::STATUS_ACTIVE)->whereNotNull('user_id')
                ->whereDoesntHave('worklogs', fn ($q) => $q->whereDate('work_date', today()))->count(),
        ]);
    }

    public function tasks(Request $request): View
    {
        $query = Task::with(['assigner:id,name', 'assignee:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('id');

        $query = ListQuery::search($query, $request, ['title', 'assignee.name', 'assigner.name']);

        return view('admin.workspace.tasks', ['items' => ListQuery::paginate($query, $request)]);
    }

    public function employee(Employee $employee): View
    {
        return view('admin.workspace.employee', [
            'person' => $employee->load(['position:id,name', 'division:id,name']),
            'logs' => $employee->worklogs()->latest('work_date')->paginate(15),
            'tasks' => Task::with('assigner:id,name')->where('assigned_to', $employee->id)->orderBy('due_date')->get(),
        ]);
    }

    /** Daftar jabatan beserta atasan dan pemegangnya. */
    public function organization(Request $request): View
    {
        $query = ListQuery::search(Position::with('parent:id,name')->withCount('employees')->orderBy('name'), $request, ['name']);

        return view('admin.workspace.organization', [
            'items' => ListQuery::paginate($query, $request),
            'holders' => Employee::where('status', Employee::STATUS_ACTIVE)->whereNotNull('position_id')->orderBy('name')->get(['id', 'name', 'position_id'])->groupBy('position_id'),
        ]);
    }
}
