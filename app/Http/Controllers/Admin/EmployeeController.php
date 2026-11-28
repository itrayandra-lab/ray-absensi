<?php

namespace App\Http\Controllers\Admin;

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
 * Data karyawan dikelola di sistem ini: identitas, perusahaan, divisi,
 * serta pengaturan absensi (cabang, jam kerja, jabatan, akun login).
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $this->branchScope($request);

        $employees = Employee::with(['company', 'division', 'branch', 'workSchedule', 'position', 'user'])
            ->when($scope, fn ($q) => $q->where('branch_id', $scope))
            ->orderBy('name')
            ->get();

        return view('admin.employees.index', compact('employees'));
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
                    'branch_id' => $data['branch_id'],
                ]);
            }

            $employee = Employee::create(array_merge($this->identity($data), [
                'user_id' => $user?->id,
                'branch_id' => $data['branch_id'],
                'work_schedule_id' => $data['work_schedule_id'],
                'position_id' => $data['position_id'],
            ]));

            if ($data['permitted_branch_ids'] !== null) {
                $employee->permittedBranches()->sync($data['permitted_branch_ids']);
            }
        });

        return redirect()->route('admin.employees.index')->with('status', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(Request $request, Employee $employee): View
    {
        $this->authorizeBranch($request, $employee);

        return view('admin.employees.form', array_merge($this->formData($request), [
            'employee' => $employee->load('user'),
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
            ]));

            if ($data['permitted_branch_ids'] !== null) {
                $employee->permittedBranches()->sync($data['permitted_branch_ids']);
            }

            // Akun login dibuat jika belum ada dan email diisi
            if (! $employee->user_id && ! empty($data['login_email'])) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['login_email'],
                    'password' => $data['password'],
                    'role' => User::ROLE_EMPLOYEE,
                    'branch_id' => $data['branch_id'],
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
            return back()->with('error', 'Karyawan sudah punya riwayat absensi, tidak bisa dihapus. Ubah statusnya menjadi Resigned saja.');
        }
        $employee->delete();

        return redirect()->route('admin.employees.index')->with('status', 'Karyawan dihapus.');
    }

    private function formData(Request $request): array
    {
        $scope = $this->branchScope($request);

        return [
            'companies' => Company::orderBy('nama')->get(),
            'divisions' => Division::orderBy('name')->get(),
            'branches' => Branch::when($scope, fn ($q) => $q->where('id', $scope))->orderBy('name')->get(),
            'schedules' => WorkSchedule::with('days')->orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'allBranches' => Branch::with('companies')->orderBy('name')->get(),
            'canSetPermittedBranches' => $scope === null,
        ];
    }

    private function authorizeBranch(Request $request, Employee $employee): void
    {
        $scope = $this->branchScope($request);
        abort_if($scope && $employee->branch_id !== $scope, 403);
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
        $isNew = $employee === null || ! $employee->exists;

        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'.($employee?->exists ? ','.$employee->id : '')],
            'name' => ['required', 'string', 'max:100'],
            'company_id' => ['required', 'exists:companies,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:Active,Resigned,Terminated'],
            'join_date' => ['nullable', 'date'],

            // Pengaturan absensi (boleh dikosongkan, diisi sebelum karyawan bisa absen)
            'branch_id' => ['nullable', 'exists:branches,id'],
            'work_schedule_id' => ['nullable', 'exists:work_schedules,id'],
            'position_id' => ['nullable', 'exists:positions,id'],

            // Akun login (opsional)
            'login_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'required_with:login_email', 'string', 'min:8'],

            // Lokasi izin tambahan (lintas perusahaan), hanya super admin yang mengatur
            'permitted_branch_ids' => ['nullable', 'array'],
            'permitted_branch_ids.*' => ['exists:branches,id'],
        ]);

        $scope = $this->branchScope($request);
        if ($scope) {
            // Admin cabang hanya bisa menempatkan karyawan di cabangnya sendiri,
            // dan tidak mengubah lokasi izin (null = tidak disentuh)
            $data['branch_id'] = $scope;
            $data['permitted_branch_ids'] = null;
        } else {
            $data['permitted_branch_ids'] = array_values(array_unique(array_map('intval', $data['permitted_branch_ids'] ?? [])));
        }

        $data['division_id'] = $data['division_id'] ?? null;
        $data['email'] = $data['email'] ?? null;
        $data['phone'] = $data['phone'] ?? null;
        $data['join_date'] = $data['join_date'] ?? null;
        $data['branch_id'] = $data['branch_id'] ?? null;
        $data['work_schedule_id'] = $data['work_schedule_id'] ?? null;
        $data['position_id'] = $data['position_id'] ?? null;
        $data['login_email'] = $data['login_email'] ?? null;
        $data['password'] = $data['password'] ?? null;

        return $data;
    }
}
