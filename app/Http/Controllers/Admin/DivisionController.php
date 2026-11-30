<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Division::withCount('employees')->orderBy('name'),
            $request,
            ['name', 'code']
        );

        return view('admin.divisions.index', [
            'divisions' => ListQuery::paginate($query, $request),
        ]);
    }

    public function create(): View
    {
        return view('admin.divisions.form', ['division' => new Division()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Division::create($this->validated($request));

        return redirect()->route('admin.divisions.index')->with('status', 'Divisi ditambahkan.');
    }

    public function edit(Division $division): View
    {
        return view('admin.divisions.form', compact('division'));
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $division->update($this->validated($request, $division));

        return redirect()->route('admin.divisions.index')->with('status', 'Divisi diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        if ($division->employees()->exists()) {
            return back()->with('error', 'Divisi masih dipakai karyawan.');
        }
        $division->delete();

        return redirect()->route('admin.divisions.index')->with('status', 'Divisi dihapus.');
    }

    private function validated(Request $request, ?Division $division = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:divisions,code'.($division?->exists ? ','.$division->id : '')],
            'name' => ['required', 'string', 'max:255'],
        ]);
    }
}
