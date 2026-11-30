<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Branch::with('companies')->withCount('employees')->orderBy('name'),
            $request,
            ['name', 'address']
        );

        return view('admin.branches.index', [
            'branches' => ListQuery::paginate($query, $request),
        ]);
    }

    public function create(): View
    {
        return view('admin.branches.form', [
            'branch' => new Branch(['radius_meter' => 100]),
            'companies' => Company::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $branch = Branch::create($data['branch']);
        $branch->companies()->sync($data['company_ids']);

        return redirect()->route('admin.branches.index')->with('status', 'Cabang berhasil ditambahkan.');
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', [
            'branch' => $branch->load('companies'),
            'companies' => Company::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request);

        $branch->update($data['branch']);
        $branch->companies()->sync($data['company_ids']);

        return redirect()->route('admin.branches.index')->with('status', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        if ($branch->employees()->exists()) {
            return back()->with('error', 'Cabang masih punya karyawan, pindahkan dulu karyawannya.');
        }
        $branch->delete();

        return redirect()->route('admin.branches.index')->with('status', 'Cabang dihapus.');
    }

    /** @return array{branch: array, company_ids: array<int>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'company_ids' => ['required', 'array', 'min:1'],
            'company_ids.*' => ['integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'min:10', 'max:5000'],
        ], [
            'company_ids.required' => 'Pilih minimal satu perusahaan yang bisa absen di cabang ini.',
            'company_ids.min' => 'Pilih minimal satu perusahaan yang bisa absen di cabang ini.',
        ]);

        return [
            'branch' => collect($data)->except('company_ids')->all(),
            'company_ids' => array_values(array_unique(array_map('intval', $data['company_ids']))),
        ];
    }
}
