<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Company::withCount(['branches', 'employees'])->orderBy('nama'),
            $request,
            ['nama', 'code', 'email', 'phone']
        );

        return view('admin.companies.index', [
            'companies' => ListQuery::paginate($query, $request),
        ]);
    }

    public function create(): View
    {
        return view('admin.companies.form', ['company' => new Company()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Company::create($this->validated($request));

        return redirect()->route('admin.companies.index')->with('status', 'Perusahaan ditambahkan.');
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.form', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($this->validated($request, $company));

        return redirect()->route('admin.companies.index')->with('status', 'Perusahaan diperbarui.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        if ($company->employees()->exists() || $company->branches()->exists()) {
            return back()->with('error', 'Perusahaan masih punya karyawan atau cabang.');
        }
        $company->delete();

        return redirect()->route('admin.companies.index')->with('status', 'Perusahaan dihapus.');
    }

    private function validated(Request $request, ?Company $company = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:companies,code'.($company?->exists ? ','.$company->id : '')],
            'nama' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);
    }
}
