<?php

namespace App\Http\Controllers\Admin;

use App\Support\ListQuery;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccessCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** kelola role dan hak akses. Dibatasi permission roles.manage. */
class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Role::with('permissions')->withCount('users')->orderBy('name'),
            $request,
            ['name']
        );
        $roles = ListQuery::paginate($query, $request);

        return view('admin.roles.index', ['roles' => $roles, 'descriptions' => AccessCatalog::permissions()]);
    }

    public function create(): View
    {
        return view('admin.roles.form', [
            'role' => new Role(),
            'permissions' => Permission::orderBy('name')->get(),
            'descriptions' => AccessCatalog::permissions(),
            'granted' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z_]*$/', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.regex' => 'Nama role hanya huruf kecil dan garis bawah, contoh: supervisor_cabang.',
            'name.unique' => 'Nama role sudah dipakai.',
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} dibuat.");
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return redirect()->route('admin.roles.index')->with('error', 'Role Super Admin selalu memiliki semua hak akses dan tidak bisa diubah.');
        }

        return view('admin.roles.form', [
            'role' => $role,
            'permissions' => Permission::orderBy('name')->get(),
            'descriptions' => AccessCatalog::permissions(),
            'granted' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return redirect()->route('admin.roles.index')->with('error', 'Role Super Admin tidak bisa diubah.');
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        // Jangan sampai akun sendiri kehilangan akses kelola role
        $newPermissions = $data['permissions'] ?? [];
        if ($request->user()->hasRole($role->name) && ! in_array('roles.manage', $newPermissions, true)
            && $request->user()->can('roles.manage')) {
            return back()->withInput()->with('error', 'Anda tidak bisa mencabut hak akses roles.manage dari role Anda sendiri.');
        }

        $role->syncPermissions($newPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')->with('status', "Hak akses role {$role->name} diperbarui.");
    }
}
