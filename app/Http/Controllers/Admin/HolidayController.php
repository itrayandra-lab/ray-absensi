<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        return view('admin.holidays.index', [
            'holidays' => Holiday::with('branch')->orderBy('date')->get(),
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
