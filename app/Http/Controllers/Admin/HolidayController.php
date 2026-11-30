<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $query = Holiday::with('branch')->orderBy('date');
        $query = ListQuery::search($query, $request, ['name', 'branch.name']);

        if ($scope = $request->query('scope')) {
            $scope === 'national'
                ? $query->whereNull('branch_id')
                : $query->whereNotNull('branch_id');
        }

        return view('admin.holidays.index', [
            'holidays' => ListQuery::paginate($query, $request),
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'scope' => ['required', 'in:national,branch'],
            'branch_id' => ['required_if:scope,branch', 'nullable', 'exists:branches,id'],
        ]);

        Holiday::create([
            'date' => $data['date'],
            'name' => $data['name'],
            'branch_id' => $data['scope'] === 'branch' ? $data['branch_id'] : null,
        ]);

        return back()->with('status', 'Hari libur ditambahkan.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('status', 'Hari libur dihapus.');
    }
}
