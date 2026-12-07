<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Data karyawan dikelola di sistem ini. Cabang absen dipilih langsung per karyawan di form.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $this->branchScope($request);

        $query = Employee::with(['company', 'division', 'branch', 'permittedBranches', 'workSchedule', 'position', 'user'])
            ->when($scope, fn ($q) => $q->inBranch($scope))
            ->orderBy('name');

        $query = ListQuery::search($query, $request, ['name', 'employee_code', 'email', 'company.nama']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($companyId = $request->query('company_id')) {
            $query->where('company_id', (int) $companyId);
        }
        // Cabang: cabang utama atau cabang tambahan karyawan
        if ($branchId = $request->query('branch_id')) {
            $query->inBranch((int) $branchId);
        }
        if ($divisionId = $request->query('division_id')) {
            $query->where('division_id', (int) $divisionId);
        }

        $employees = ListQuery::paginate($query, $request);
        $companyOptions = Company::orderBy('nama')->pluck('nama', 'id')->all();
        $branchOptions = Branch::query()->when($scope, fn ($q) => $q->whereKey($scope))->orderBy('name')->pluck('name', 'id')->all();
        $divisionOptions = Division::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.employees.index', compact('employees', 'companyOptions', 'branchOptions', 'divisionOptions'));
    }

    public function create(Request $request): View
    {
        return view('admin.employees.form', array_merge($this->formData($request), [
            'employee' => new Employee(['status' => Employee::STATUS_ACTIVE]),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $user = null;
            if (! empty($data['login_email'])) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['login_email'],
                    'password' => $data['password'],
                    'role' => User::ROLE_EMPLOYEE,
                ]);
            }

            $employee = Employee::create(array_merge($this->identity($data), [
                'user_id' => $user?->id,
                'branch_id' => $data['branch_id'],
                'work_schedule_id' => $data['work_schedule_id'],
                'position_id' => $data['position_id'],
                'bebas_lokasi' => $data['bebas_lokasi'],
            ]));
            $employee->permittedBranches()->sync($data['branch_ids']);
        });

        return redirect()->route('admin.employees.index')->with('status', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(Request $request, Employee $employee): View
    {
        $this->authorizeBranch($request, $employee);

        return view('admin.employees.form', array_merge($this->formData($request), [
            'employee' => $employee->load('user', 'company'),
        ]));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeBranch($request, $employee);
        $data = $this->validated($request, $employee);

        DB::transaction(function () use ($data, $employee) {
            $employee->update(array_merge($this->identity($data), [
                'branch_id' => $data['branch_id'],
                'work_schedule_id' => $data['work_schedule_id'],
                'position_id' => $data['position_id'],
                'bebas_lokasi' => $data['bebas_lokasi'],
            ]));
            $employee->permittedBranches()->sync($data['branch_ids']);


            // Akun login dibuat jika belum ada dan email diisi
            if (! $employee->user_id && ! empty($data['login_email'])) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['login_email'],
                    'password' => $data['password'],
                    'role' => User::ROLE_EMPLOYEE,
                ]);
                $employee->update(['user_id' => $user->id]);
            }
        });

        return redirect()->route('admin.employees.index')->with('status', 'Data karyawan diperbarui.');
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeBranch($request, $employee);

        if ($employee->attendances()->exists()) {
            return back()->with('error', 'Karyawan sudah punya riwayat absensi, tidak bisa dihapus. Ubah statusnya menjadi Resign saja.');
        }
        $employee->delete();

        return redirect()->route('admin.employees.index')->with('status', 'Karyawan dihapus.');
    }

    private function formData(Request $request): array
    {
        $scope = $this->branchScope($request);

        return [
            'companies' => Company::orderBy('nama')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'divisions' => Division::orderBy('name')->get(),
            'schedules' => WorkSchedule::with('days')->orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
        ];
    }

    /** Admin cabang hanya mengelola karyawan yang boleh absen di cabangnya. */
    private function authorizeBranch(Request $request, Employee $employee): void
    {
        $scope = $this->branchScope($request);
        abort_if($scope && ! $employee->allowedBranches()->contains('id', $scope), 403);
    }

    private function identity(array $data): array
    {
        return [
            'employee_code' => $data['employee_code'],
            'name' => $data['name'],
            'company_id' => $data['company_id'],
            'division_id' => $data['division_id'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'status' => $data['status'],
            'join_date' => $data['join_date'],
        ];
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'.($employee?->exists ? ','.$employee->id : '')],
            'name' => ['required', 'string', 'max:100'],
            'company_id' => ['required', 'exists:companies,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:Active,Resigned,Terminated'],
            'join_date' => ['nullable', 'date'],

            // Jam kerja (boleh dikosongkan, diisi sebelum karyawan bisa absen)
            'work_schedule_id' => ['nullable', 'exists:work_schedules,id'],
            'position_id' => ['nullable', 'exists:positions,id'],

            // Akun login (opsional)
            'login_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'required_with:login_email', 'string', 'min:8'],

        ]);

        // Cabang utama selalu boleh dipakai absen. Bebas lokasi mengabaikan daftar cabang absen.
        $data['bebas_lokasi'] = $request->boolean('bebas_lokasi');
        $extra = $data['bebas_lokasi'] ? [] : array_map('intval', $data['branch_ids'] ?? []);
        $data['branch_ids'] = array_values(array_unique([(int) $data['branch_id'], ...$extra]));

        // Admin cabang hanya boleh mengatur karyawan yang boleh absen di cabangnya
        $scope = $this->branchScope($request);
        abort_if($scope && ! in_array($scope, $data['branch_ids'], true), 403, 'Cabang Anda harus termasuk cabang absen karyawan ini.');

        foreach (['division_id', 'email', 'phone', 'join_date', 'work_schedule_id', 'position_id', 'login_email', 'password'] as $key) {
            $data[$key] = $data[$key] ?? null;
        }
        return $data;
    }
}
