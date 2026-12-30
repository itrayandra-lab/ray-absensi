<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use App\Services\SsoUserApiException;
use App\Services\SsoUserService;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Atur akses user: role, cabang, dan reset password. Dipakai saat user lupa akses
 * atau saat akses perlu diubah.
 */
class UserAccessController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['employee', 'branch', 'roles'])->orderBy('name');
        $query = ListQuery::search($query, $request, ['name', 'email', 'employee.employee_code', 'employee.name']);

        if ($role = $request->query('role')) {
            $query->whereHas('roles', fn ($r) => $r->where('name', $role));
        }

        $users = ListQuery::paginate($query, $request);
        $roleOptions = Role::orderBy('name')->pluck('name')->mapWithKeys(fn ($name) => [$name => $name])->all();

        return view('admin.users.index', compact('users', 'roleOptions'));
    }

    public function edit(Request $request, User $user): View
    {
        $this->guardTarget($request, $user);

        return view('admin.users.edit', [
            'user' => $user->load(['employee', 'roles']),
            'roles' => $this->assignableRoles($request),
            'branches' => Branch::orderBy('name')->get(),
            'ssoConfigured' => app(SsoUserService::class)->configured(),
            // Karyawan yang belum punya akun (terputus), untuk dihubungkan ke akun ini
            'freeEmployees' => Employee::with('company')->whereNull('user_id')->orderBy('name')->get(),
        ]);
    }

    /** Hubungkan akun ke satu karyawan yang belum punya akun, atau putuskan (employee_id kosong). */
    public function linkEmployee(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($request, $user);
        $data = $request->validate(['employee_id' => ['nullable', 'integer', 'exists:employees,id']]);

        DB::transaction(function () use ($user, $data) {
            $current = $user->employee;
            $target = $data['employee_id'] ? Employee::lockForUpdate()->findOrFail($data['employee_id']) : null;

            if ($target && $target->user_id && $target->user_id !== $user->id) {
                throw ValidationException::withMessages(['employee_id' => 'Karyawan ini sudah terhubung ke akun lain.']);
            }
            if ($target && User::where('username', $target->employee_code)->where('id', '!=', $user->id)->exists()) {
                throw ValidationException::withMessages(['employee_id' => 'ID karyawan ini sudah menjadi username akun lain. Gabungkan akun gandanya dulu.']);
            }

            // Satu akun hanya untuk satu karyawan: karyawan lama dilepas
            if ($current && $current->isNot($target)) {
                $current->update(['user_id' => null]);
            }
            $target?->update(['user_id' => $user->id]);
            $user->forceFill(['username' => $target?->employee_code])->save();
        });

        $message = $data['employee_id'] ? "{$user->name} dihubungkan ke karyawan." : "{$user->name} diputus dari data karyawan.";

        return redirect()->route('admin.users.edit', $user)->with('status', $message);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($request, $user);

        $assignable = $this->assignableRoles($request)->pluck('name')->all();

        $data = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:'.implode(',', $assignable)],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'create_sso' => ['nullable', 'boolean'],
            // Dicentang "Buat akun SSO Raycorp" berarti password wajib diisi (sekalian jadi password SSO).
            'password' => ['nullable', 'required_if:create_sso,1', 'confirmed', Password::min(8)],
        ], [
            'roles.*.in' => 'Role yang dipilih tidak tersedia untuk Anda.',
            'password.required_if' => 'Isi password baru untuk membuat akun SSO Raycorp.',
        ]);

        // Buat akun SSO Raycorp (POST /api/users) bila dicentang dan belum terhubung.
        // Nama, employee_id (= ID karyawan / username), dan email diambil otomatis;
        // email kosong dibuat {id_karyawan}@rayandra.com. Admin cukup isi password;
        // password itu juga memperbarui password lokal akun ini.
        $ssoResult = null;
        $employeeId = $user->employee?->employee_code ?? $user->username;
        if (! empty($data['create_sso']) && ! $user->sso_sub && ! empty($data['password']) && $employeeId) {
            try {
                $ssoResult = app(SsoUserService::class)->createUser([
                    'name' => $user->employee?->name ?? $user->name,
                    'employee_id' => $employeeId,
                    'email' => $user->email ?? $user->employee?->email ?? "{$employeeId}@rayandra.com",
                    'password' => $data['password'],
                ]);
            } catch (SsoUserApiException $e) {
                if ($e->status === 422 && $e->errors) {
                    throw ValidationException::withMessages($e->errors);
                }

                return back()->withInput($request->except('password'))->with('error', $e->getMessage());
            }
        }

        // Tidak boleh mengubah role sendiri, supaya tidak terkunci dari sistem
        if (! $user->is($request->user())) {
            $newRoles = $data['roles'] ?? [];
            // Role super admin hanya bisa dikelola super admin
            if ($user->hasRole(User::ROLE_SUPER_ADMIN) && ! $request->user()->hasRole(User::ROLE_SUPER_ADMIN)) {
                abort(403);
            }
            $user->syncRoles($newRoles);
            $user->syncLegacyRoleColumn();
        } else {
            $request->session()->flash('warning', 'Role Anda sendiri tidak diubah. Minta admin lain jika perlu.');
        }

        $user->forceFill(['branch_id' => $data['branch_id'] ?? null])->save();

        if (! empty($data['password'])) {
            // Password yang diisi memperbarui password lokal (cast 'hashed' di model)
            // sekaligus dipakai membuat akun SSO di atas bila dicentang.
            $user->forceFill(['password' => $data['password']])->save();
        }

        if ($ssoResult) {
            // Kaitkan akun lokal dengan user SSO (sub) dan isi email lokal bila masih kosong,
            // supaya provisioning saat login SSO mencocokkan akun yang sama.
            $updates = [];
            if ($ssoResult['outcome'] === 'created') {
                $sub = $ssoResult['data']['uuid'] ?? $ssoResult['data']['id'] ?? null;
                if ($sub && ! User::where('sso_sub', $sub)->where('id', '!=', $user->id)->exists()) {
                    $updates['sso_sub'] = (string) $sub;
                }
            }
            $ssoEmail = $user->email ?? $user->employee?->email ?? "{$employeeId}@rayandra.com";
            if (! $user->email && ! User::where('email', $ssoEmail)->where('id', '!=', $user->id)->exists()) {
                $updates['email'] = $ssoEmail;
            }
            if ($updates) {
                $user->forceFill($updates)->save();
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        if (($ssoResult['outcome'] ?? null) === 'already_exists') {
            return redirect()->route('admin.users.edit', $user)
                ->with('warning', "Akses {$user->name} diperbarui. Akun ini sudah terdaftar di SSO Raycorp (email/ID karyawan sudah dipakai) — password SSO lama tidak diubah.");
        }

        if (($ssoResult['outcome'] ?? null) === 'created') {
            $username = $ssoResult['data']['username'] ?? $employeeId;

            return redirect()->route('admin.users.edit', $user)
                ->with('status', "Akses {$user->name} diperbarui dan akun SSO Raycorp berhasil dibuat. User bisa langsung login dengan ID karyawan {$employeeId} (username: {$username}) dan password yang baru dibuat.");
        }

        return redirect()->route('admin.users.index')->with('status', "Akses {$user->name} diperbarui.");
    }

    /** Hapus akun permanen. Data karyawan tetap ada, hanya terlepas dari akun login-nya. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($request, $user);
        abort_if($user->is($request->user()), 403, 'Akun sendiri tidak bisa dihapus.');

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', "Akun {$name} dihapus.");
    }

    /** Role yang boleh diberikan oleh user yang sedang login. */

    private function assignableRoles(Request $request)
    {
        return Role::query()
            ->when(! $request->user()->hasRole(User::ROLE_SUPER_ADMIN), fn ($q) => $q->where('name', '!=', User::ROLE_SUPER_ADMIN))
            ->orderBy('name')
            ->get();
    }

    /** Super admin bisa mengubah siapa saja. Lainnya tidak boleh menyentuh super admin. */
    private function guardTarget(Request $request, User $user): void
    {
        if ($user->hasRole(User::ROLE_SUPER_ADMIN) && ! $request->user()->hasRole(User::ROLE_SUPER_ADMIN)) {
            abort(403, 'Hanya super admin yang bisa mengubah akun super admin.');
        }
    }
}
