<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Rekap Bulanan</h2>
        </div>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4">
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
                @include('admin.partials.per-page-select')
                <a href="{{ route('admin.reports.export', ['month' => $month, 'branch_id' => $branchId]) }}"
                    class="btn-success">Export Excel</a>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Perusahaan</th>
                            <th>Cabang</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Template</th>
                            <th class="text-right">Hari kerja</th>
                            <th class="text-right">Hadir</th>
                            <th class="text-right">Tepat waktu</th>
                            <th class="text-right">Terlambat</th>
                            <th class="text-right">Dinas</th>
                            <th class="text-right">Izin/Cuti/Sakit</th>
                            <th class="text-right">Alpha</th>
                            <th class="text-right">Luar radius</th>
                            <th class="text-right">Lupa out</th>
                            <th class="text-right">Menunggu review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>{{ $r['employee_code'] }}</td>
                                <td>{{ $r['name'] }}</td>
                                <td>{{ $r['company'] }}</td>
                                <td>{{ $r['branch'] }}</td>
                                <td>{{ $r['division'] }}</td>
                                <td>{{ $r['position'] }}</td>
                                <td>{{ $r['schedule'] }}</td>
                                <td class="text-right">{{ $r['work_days'] }}</td>
                                <td class="text-right">{{ $r['present'] }}</td>
                                <td class="text-right">{{ $r['on_time'] }}</td>
                                <td class="text-right">{{ $r['late'] }}</td>
                                <td class="text-right">{{ $r['dinas'] }}</td>
                                <td class="text-right">{{ $r['leave'] }}</td>
                                <td class="text-right {{ $r['alpha'] ? 'text-rose-600 font-semibold' : '' }}">{{ $r['alpha'] }}</td>
                                <td class="text-right">{{ $r['out_of_radius'] }}</td>
                                <td class="text-right">{{ $r['missing_checkout'] }}</td>
                                <td class="text-right">{{ $r['pending_review'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="17" class="py-10 text-center text-slate-500">Belum ada karyawan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $rows])
            </div>
            <p class="text-xs text-slate-500">Alpha = hari kerja yang sudah lewat tanpa check-in, bukan hari libur, dinas, atau izin/cuti/sakit yang disetujui.</p>
        </div>
    </div>
</x-app-layout>
