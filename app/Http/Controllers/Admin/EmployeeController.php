<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EmployeeExport;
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
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\View\View;

/**
 * Data karyawan dikelola di sistem ini. Cabang absen dipilih langsung per karyawan di form.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = ListQuery::paginate($this->employeeQuery($request), $request);
        $scope = $this->branchScope($request);
        $companyOptions = Company::orderBy('nama')->pluck('nama', 'id')->all();
        $branchOptions = Branch::query()->when($scope, fn ($q) => $q->whereKey($scope))->orderBy('name')->pluck('name', 'id')->all();
        $divisionOptions = Division::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.employees.index', compact('employees', 'companyOptions', 'branchOptions', 'divisionOptions'));
    }

    /** Export data karyawan sesuai filter yang sedang dipakai di daftar. */
    public function export(Request $request)
    {
        $rows = $this->employeeQuery($request)->get();

        return Excel::download(new EmployeeExport($rows), 'data-karyawan-'.now()->format('Y-m-d').'.xlsx');
    }

    /** Daftar karyawan dengan pencarian, filter, dan pembatasan cabang. Dipakai daftar dan export. */
    private function employeeQuery(Request $request)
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

        return $query;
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

        DB::transaction(function () use ($data, $request) {
            // Setiap karyawan baru langsung punya akun user (muncul di Pengguna & Akses)
            $user = $this->createAccount($data);

            $employee = Employee::create(array_merge($this->identity($data, $request), [
                'user_id' => $user->id,
                'branch_id' => $data['branch_id'],
                'work_schedule_id' => $data['work_schedule_id'],
                'position_id' => $data['position_id'],
                'bebas_lokasi' => $data['bebas_lokasi'],
            ]));
            $employee->permittedBranches()->sync($data['branch_ids']);
        });

        return redirect()->route('admin.employees.index')->with('status', 'Karyawan berhasil ditambahkan.');
    }

    /** Detail karyawan (read-only). Data sensitif hanya tampil dengan izin employees.sensitive. */
    public function show(Request $request, Employee $employee): View
    {
        $this->authorizeBranch($request, $employee);

        return view('admin.employees.show', [
            'employee' => $employee->load(['user', 'company', 'division', 'position', 'branch', 'workSchedule']),
            'branches' => $employee->allowedBranches(),
            'canSensitive' => $request->user()->can('employees.sensitive'),
            'canContract' => $request->user()->can('employees.contract'),
        ]);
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

        DB::transaction(function () use ($data, $employee, $request) {
            $employee->update(array_merge($this->identity($data, $request), [
                'branch_id' => $data['branch_id'],
                'work_schedule_id' => $data['work_schedule_id'],
                'position_id' => $data['position_id'],
                'bebas_lokasi' => $data['bebas_lokasi'],
            ]));
            $employee->permittedBranches()->sync($data['branch_ids']);


            if (! $employee->user_id) {
                // Saat edit, akun opsional: dibuat hanya kalau email login diisi
                if (! empty($data['login_email'])) {
                    $employee->update(['user_id' => $this->createAccount($data)->id]);
                }
            } else {
                // Username mengikuti ID karyawan. Dilewati kalau sudah dipakai akun lain, supaya edit data tidak terblokir.
                $taken = User::where('username', $data['employee_code'])->where('id', '!=', $employee->user_id)->exists();
                if (! $taken) {
                    $employee->user->forceFill(['username' => $data['employee_code']])->save();
                }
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

    /**
     * Data karyawan yang boleh diubah user ini. Data sensitif dan akhir kontrak tidak ditulis
     * kalau user tidak punya izinnya, jadi nilai lama tidak tertimpa.
     */
    private function identity(array $data, Request $request): array
    {
        $attributes = [
            'employee_code' => $data['employee_code'],
            'name' => $data['name'],
            'company_id' => $data['company_id'],
            'division_id' => $data['division_id'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'status' => $data['status'],
            'join_date' => $data['join_date'],
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'] ?? null,
            'place_of_birth' => $data['place_of_birth'] ?? null,
            'religion' => $data['religion'] ?? null,
            'additional_phone' => $data['additional_phone'] ?? null,
            'citizen_address' => $data['citizen_address'] ?? null,
            'residential_address' => $data['residential_address'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
        ];

        $user = $request->user();
        if ($user->can('employees.sensitive')) {
            foreach (['nik', 'npwp', 'bank_name', 'bank_account', 'bank_account_holder', 'bpjs_ketenagakerjaan', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan', 'bpjs_kesehatan_date'] as $key) {
                $attributes[$key] = $data[$key] ?? null;
            }
        }
        if ($user->can('employees.contract')) {
            $attributes['contract_end_date'] = $data['contract_end_date'] ?? null;
        }

        return $attributes;
    }

    /** Akun user karyawan: username = ID karyawan. Tanpa password awal, diisi acak (login lewat SSO atau reset password). */
    private function createAccount(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['login_email'],
            'username' => $data['employee_code'],
            'password' => $data['password'] ?? Str::random(40),
            'role' => User::ROLE_EMPLOYEE,
        ]);
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'.($employee?->exists ? ','.$employee->id : ''), ...($employee?->exists ? [] : ['unique:users,username'])],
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
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Laki-Laki,Perempuan'],
            'place_of_birth' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:30'],
            'additional_phone' => ['nullable', 'string', 'max:30'],
            'citizen_address' => ['nullable', 'string', 'max:1000'],
            'residential_address' => ['nullable', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'contract_end_date' => ['nullable', 'date'],
            'nik' => ['nullable', 'string', 'max:20'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:30'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
            'bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],
            'bpjs_ketenagakerjaan_date' => ['nullable', 'date'],
            'bpjs_kesehatan' => ['nullable', 'string', 'max:30'],
            'bpjs_kesehatan_date' => ['nullable', 'date'],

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

        foreach (['division_id', 'email', 'phone', 'join_date', 'birth_date', 'work_schedule_id', 'position_id', 'login_email', 'password'] as $key) {
            $data[$key] = $data[$key] ?? null;
        }
        return $data;
    }
}
