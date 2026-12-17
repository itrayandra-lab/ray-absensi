<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Karyawan</h2>
            <div class="flex items-center gap-2">
                @can('employees.export')
                    <a href="{{ route('admin.employees.export', request()->only(['q', 'status', 'company_id', 'branch_id', 'division_id'])) }}" class="btn-secondary">Export Excel</a>
                @endcan
                <a href="{{ route('admin.employees.create') }}" class="btn-primary">+ Karyawan</a>
            </div>
        </div>
    </x-slot>

    <div>
        <div class="space-y-4">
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

            <div class="card overflow-hidden">
                {{-- HP: daftar kartu --}}
                <ul class="divide-y divide-slate-100 md:hidden">
                    @forelse ($employees as $employee)
                        @php
                            $cabangs = collect([$employee->branch])->merge($employee->permittedBranches)->filter()->unique('id')->values();
                        @endphp
                        <li class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 break-words">
                                        {{ $employee->name }}
                                        @if ($employee->status !== 'Active')
                                            <span class="ml-1 text-xs font-normal text-rose-600">({{ __('humora.status.employee.'.$employee->status) }})</span>
                                        @endif
                                    </p>
                                    <p class="font-mono text-xs text-slate-500">{{ $employee->employee_code }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3 text-sm">
                                    <a href="{{ route('admin.employees.edit', $employee) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}"
                                        data-confirm="Hapus karyawan ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus karyawan" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>
                            <dl class="grid grid-cols-1 gap-x-4 gap-y-1 text-sm">
                                <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Perusahaan</dt><dd class="min-w-0 text-slate-900">{{ $employee->company_name ?? '-' }}</dd></div>
                                <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Divisi</dt><dd class="min-w-0 text-slate-900">{{ $employee->division_name ?? '-' }} · {{ $employee->position?->name ?? '—' }}</dd></div>
                                <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Cabang absen</dt><dd class="min-w-0 text-slate-900">
                                    @if ($cabangs->isEmpty())
                                        <span class="text-amber-700">Belum diatur</span>
                                    @else
                                        {{ $cabangs->first()->name }}
                                        @if ($cabangs->count() > 1)
                                            <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600" title="{{ $cabangs->pluck('name')->implode(', ') }}">+{{ $cabangs->count() - 1 }}</span>
                                        @endif
                                    @endif
                                </dd></div>
                                <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Jam kerja</dt><dd class="min-w-0 text-slate-900">{{ $employee->workSchedule?->name ?? '—' }}</dd></div>
                            </dl>
                        </li>
                    @empty
                        <li class="p-8 text-center text-sm text-slate-500">Belum ada karyawan. Ketuk <b>+ Karyawan</b> untuk menambahkan.</li>
                    @endforelse
                </ul>

                {{-- Desktop: tabel --}}
                <div class="hidden overflow-x-auto md:block">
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
                </div>

                @include('admin.partials.list-footer', ['rows' => $employees])
            </div>
        </div>
    </div>
</x-app-layout>
