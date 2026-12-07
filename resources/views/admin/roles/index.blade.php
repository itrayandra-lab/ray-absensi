<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Role & Hak Akses</h2>
    </x-slot>

    <div>
        <div class="max-w-5xl space-y-4">
            @include('admin.partials.flash')
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-slate-600">Tentukan apa saja yang boleh dilakukan tiap role. Role baru bisa dibuat sesuai kebutuhan.</p>
                <a href="{{ route('admin.roles.create') }}" class="btn-primary">Buat role</a>
            </div>

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama role'])

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Jumlah pengguna</th>
                            <th>Hak akses</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr class="align-top">
                                <td class="font-mono font-medium">{{ $role->name }}</td>
                                <td>{{ $role->users_count }}</td>
                                <td class="text-xs text-slate-600">
                                    @if ($role->name === 'super_admin')
                                        Semua hak akses (dikunci)
                                    @else
                                        {{ $role->permissions->map(fn ($p) => $descriptions[$p->name] ?? $p->name)->implode(', ') ?: 'Tanpa hak akses' }}
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($role->name !== 'super_admin')
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="link text-sm">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $roles])
            </div>
        </div>
    </div>
</x-app-layout>
