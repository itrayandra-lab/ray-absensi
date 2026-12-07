<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Pengguna & Akses</h2>
    </x-slot>

    <div>
        <div class="max-w-6xl space-y-4">
            @include('admin.partials.flash')
            <p class="text-sm text-slate-600">Atur role, cabang, dan reset password untuk pengguna yang lupa akses atau perlu perubahan hak akses.</p>

            @include('admin.partials.list-toolbar', [
                'placeholder' => 'Cari nama, email, atau ID karyawan',
                'filters' => [['name' => 'role', 'label' => 'Role', 'options' => $roleOptions]],
            ])

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>ID karyawan / email</th>
                            <th>Role</th>
                            <th>Cabang</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $u)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $u->name }}</div>
                                    @if ($u->employee)<div class="text-xs text-slate-500">Karyawan</div>@endif
                                </td>
                                <td class="font-mono text-xs">{{ $u->employee?->employee_code ?? $u->email ?? '-' }}</td>
                                <td>
                                    @forelse ($u->roles as $role)
                                        <span class="badge-slate">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-slate-400">Belum ada role</span>
                                    @endforelse
                                </td>
                                <td>{{ $u->branch?->name ?? '-' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="link text-sm">Atur akses</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $users])
            </div>
        </div>
    </div>
</x-app-layout>
