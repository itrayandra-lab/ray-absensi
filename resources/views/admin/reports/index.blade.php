<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Rekap Bulanan</h2>
        </div>
    </x-slot>

    <div>
        <div class="space-y-4">
            <form method="GET" class="card p-4 flex flex-wrap gap-3 items-end text-sm" data-live-filter>
                <div>
                    <label class="label">Bulan</label>
                    <input type="month" name="month" value="{{ $month }}" class="input !w-auto">
                </div>
                @if ($branches->isNotEmpty())
                    <div>
                        <label class="label">Cabang</label>
                        <select name="branch_id" class="input !w-auto">
                            <option value="">Semua (konsolidasi)</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="rep-q">Cari</label>
                    <input id="rep-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, ID karyawan, atau cabang" class="input">
                </div>
                <a href="{{ route('admin.reports.export', ['month' => $month, 'branch_id' => $branchId]) }}"
                    class="btn-success">Export Excel</a>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Perusahaan & cabang</th>
                            <th>Divisi, jabatan & jam kerja</th>
                            <th>Kehadiran</th>
                            @canany(['reports.export', 'reports.detail'])
                                <th>Aksi</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr class="align-top">
                                <td class="whitespace-nowrap">
                                    <div class="font-medium">{{ $r['name'] }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $r['employee_code'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $r['company'] ?: '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $r['branch'] ?: '-' }}</div>
                                </td>
                                <td>
                                    <div>{{ collect([$r['division'], $r['position']])->filter()->implode(' · ') ?: '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $r['schedule'] ?: '-' }}</div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div>Hadir <span class="font-semibold">{{ $r['present'] }}</span> dari {{ $r['work_days'] }} hari</div>
                                    <div class="text-xs text-slate-500">Tepat waktu {{ $r['on_time'] }} · Terlambat {{ $r['late'] }} · Dinas {{ $r['dinas'] }} · Izin & Cuti {{ $r['leave'] }}</div>
                                </td>
                                @canany(['reports.export', 'reports.detail'])
                                    <td class="whitespace-nowrap space-x-2">
                                        @can('reports.detail')
                                            <a href="{{ route('admin.reports.detail', ['employee' => $r['employee_id'], 'month' => $month]) }}"
                                                class="btn-secondary !py-1 !text-xs">Detail</a>
                                        @endcan
                                        @can('reports.export')
                                            <a href="{{ route('admin.reports.export', ['month' => $month, 'branch_id' => $branchId, 'employee_code' => $r['employee_code']]) }}"
                                                class="btn-secondary !py-1 !text-xs">Export</a>
                                        @endcan
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->hasAnyPermission(['reports.export', 'reports.detail']) ? 5 : 4 }}" class="py-10 text-center text-slate-500">Belum ada karyawan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $rows])
            </div>
        </div>
    </div>
</x-app-layout>
