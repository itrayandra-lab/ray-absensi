<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Karyawan</h2>
            <a href="{{ route('admin.employees.create') }}" class="btn-primary">+ Karyawan</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4" x-data="{ q: '' }">
            @include('admin.partials.flash')

            <div class="relative max-w-sm">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" x-model.debounce.150ms="q" placeholder="Cari nama, ID karyawan, atau cabang…" class="input !pl-9">
            </div>

            @include('admin.partials.list-toolbar', [
    'placeholder' => 'Cari nama, ID karyawan, atau perusahaan',
    'filters' => [
        ['name' => 'status', 'label' => 'Status', 'options' => ['Active' => 'Aktif', 'Resigned' => 'Resign', 'Terminated' => 'Diberhentikan']],
        ['name' => 'company_id', 'label' => 'Perusahaan', 'options' => $companyOptions],
    ],
])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>ID karyawan</th>
                            <th>Nama</th>
                            <th>Perusahaan</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Cabang absen</th>
                            <th>Jam kerja</th>
                            <th>Login</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            <tr x-show="!q || $el.textContent.toLowerCase().includes(q.toLowerCase())">
                                <td class="font-mono text-xs">{{ $employee->employee_code }}</td>
                                <td>
                                    <span class="font-medium">{{ $employee->name }}</span>
                                    @if ($employee->status !== 'Active')
                                        <span class="ml-1 text-xs text-rose-600">({{ $employee->status }})</span>
                                    @endif
                                </td>
                                <td>{{ $employee->company_name ?? '-' }}</td>
                                <td>{{ $employee->division_name ?? '-' }}</td>
                                <td>{{ $employee->position?->name ?? '—' }}</td>
                                <td>{{ $employee->allowedBranches()->pluck('name')->implode(', ') ?: '—' }}</td>
                                <td>{{ $employee->workSchedule?->name ?? '—' }}</td>
                                <td>{{ $employee->user?->email ?? '—' }}</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.employees.edit', $employee) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="inline" onsubmit="return confirm('Hapus karyawan ini?')">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-10 text-center text-slate-500">Belum ada karyawan. Klik <b>+ Karyawan</b> untuk menambahkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $employees])
            </div>
        </div>
    </div>
</x-app-layout>
