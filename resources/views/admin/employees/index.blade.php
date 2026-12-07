<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Karyawan</h2>
            <a href="{{ route('admin.employees.create') }}" class="btn-primary">+ Karyawan</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', [
                'placeholder' => 'Cari nama, ID karyawan, atau perusahaan',
                'filters' => [
                    ['name' => 'status', 'label' => 'Status', 'options' => ['Active' => 'Aktif', 'Resigned' => 'Resign', 'Terminated' => 'Diberhentikan']],
                    ['name' => 'company_id', 'label' => 'Perusahaan', 'options' => $companyOptions],
                    ['name' => 'branch_id', 'label' => 'Cabang', 'options' => $branchOptions],
                    ['name' => 'division_id', 'label' => 'Divisi', 'options' => $divisionOptions],
                ],
            ])

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Perusahaan, divisi, jabatan</th>
                            <th>Cabang absen</th>
                            <th>Jam kerja</th>
                            <th class="text-right"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            @php
                                // Cabang absen: cabang utama dan cabang tambahan, dimuat sekali lewat eager load
                                $cabangs = collect([$employee->branch])->merge($employee->permittedBranches)->filter()->unique('id')->values();
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-900">
                                        {{ $employee->name }}
                                        @if ($employee->status !== 'Active')
                                            <span class="ml-1 text-xs font-normal text-rose-600">({{ __('humora.status.employee.'.$employee->status) }})</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-xs text-slate-500">{{ $employee->employee_code }}</div>
                                    @if ($employee->user)
                                        <div class="max-w-[16rem] truncate text-xs text-slate-500" title="{{ $employee->user->email }}">{{ $employee->user->email }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-sm text-slate-900">{{ $employee->company_name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $employee->division_name ?? '-' }} · {{ $employee->position?->name ?? '—' }}
                                    </div>
                                </td>
                                <td class="text-sm">
                                    @if ($cabangs->isEmpty())
                                        <span class="text-amber-700">Belum diatur</span>
                                    @else
                                        <span class="whitespace-nowrap">
                                            {{ $cabangs->first()->name }}
                                            @if ($cabangs->count() > 1)
                                                <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600" title="{{ $cabangs->pluck('name')->implode(', ') }}">+{{ $cabangs->count() - 1 }}</span>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-sm">{{ $employee->workSchedule?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('admin.employees.edit', $employee) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="ml-3 inline"
                                        data-confirm="Hapus karyawan ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus karyawan" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada karyawan. Klik <b>+ Karyawan</b> untuk menambahkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $employees])
            </div>
        </div>
    </div>
</x-app-layout>
