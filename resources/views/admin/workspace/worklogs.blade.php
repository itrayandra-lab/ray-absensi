<x-app-layout>
    <x-slot name="header"><h2 class="page-title">Pantau Jurnal Kerja</h2></x-slot>
    <div class="space-y-4">
        @if ($missingToday > 0)
            <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $missingToday }} karyawan belum mengisi jurnal hari ini.</p>
        @endif
        @include('admin.partials.list-toolbar', [
            'placeholder' => 'Cari karyawan, aktivitas, atau kendala',
            'filters' => [
                ['name' => 'range', 'label' => 'Periode', 'options' => $ranges],
                ['name' => 'division', 'label' => 'Divisi', 'options' => $divisions],
            ],
        ])
        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Aktivitas</th><th>Hasil</th><th>Kendala</th><th>Catatan</th></tr></thead>
                <tbody>
                    @forelse ($items as $log)
                        <tr>
                            <td class="whitespace-nowrap">{{ $log->work_date->format('d M Y') }}</td>
                            <td class="font-medium">
                                @can('workspace.monitor.detail')<a href="{{ route('admin.workspace.employee', $log->employee_id) }}" class="link">{{ $log->employee->name }}</a>@else{{ $log->employee->name }}@endcan
                                <span class="block text-xs font-normal text-slate-500">{{ $log->employee->division?->name }}</span>
                            </td>
                            <td class="min-w-[14rem]">{{ $log->activity }}</td>
                            <td class="min-w-[10rem]">{{ $log->result ?: '-' }}</td>
                            <td class="min-w-[10rem] {{ $log->issue ? 'text-rose-700' : '' }}">{{ $log->issue ?: '-' }}</td>
                            <td class="min-w-[10rem]">{{ $log->notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada jurnal kerja.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $items])
        </div>
    </div>
</x-app-layout>
