<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\LocationEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lokasi absen khusus (event). Semua karyawan boleh absen di cabang yang dipilih selama rentang tanggal. */
class LocationEventController extends Controller
{
    public function index(): View
    {
        return view('admin.location-events.index', [
            'events' => LocationEvent::with('branch')->latest('start_date')->limit(100)->get(),
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'branch_id' => ['required', 'exists:branches,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        LocationEvent::create($data + ['created_by' => $request->user()->id]);

        return back()->with('status', 'Event ditambahkan. Semua karyawan bisa absen di cabang itu pada tanggal tersebut.');
    }

    public function destroy(LocationEvent $locationEvent): RedirectResponse
    {
        $locationEvent->delete();

        return back()->with('status', 'Event dihapus.');
    }
}
