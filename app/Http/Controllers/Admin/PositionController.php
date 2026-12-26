<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Position::withCount('employees')->orderBy('name'),
            $request,
            ['name']
        );

        return view('admin.masters.index', [
            'title' => 'Jabatan',
            'items' => ListQuery::paginate($query, $request),
            'routePrefix' => 'admin.positions',
        ]);
    }

    public function create(): View
    {
        return view('admin.masters.form', ['title' => 'Jabatan', 'item' => new Position(), 'routePrefix' => 'admin.positions', 'parents' => $this->parents()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Position::create($this->validated($request));

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan ditambahkan.');
    }

    public function edit(Position $position): View
    {
        return view('admin.masters.form', ['title' => 'Jabatan', 'item' => $position, 'routePrefix' => 'admin.positions', 'parents' => $this->parents($position)]);
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        $position->update($this->validated($request, $position));

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan diperbarui.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        if ($position->employees()->exists()) {
            return back()->with('error', 'Jabatan ini masih dipakai karyawan.');
        }
        $position->delete();

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan dihapus.');
    }

    private function validated(Request $request, ?Position $item = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:positions,name'.($item?->exists ? ','.$item->id : '')],
            // Atasan tidak boleh jabatan itu sendiri atau jabatan di bawahnya (mencegah putaran)
            'parent_id' => ['nullable', 'exists:positions,id', Rule::notIn($item?->exists ? [$item->id, ...$item->descendantIds()] : [])],
        ]);
    }

    private function parents(?Position $item = null)
    {
        $exclude = $item?->exists ? [$item->id, ...$item->descendantIds()] : [];

        return Position::whereNotIn('id', $exclude)->orderBy('name')->get(['id', 'name']);
    }
}
