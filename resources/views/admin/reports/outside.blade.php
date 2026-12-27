<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Rekap Diluar Jam Kerja</h2>
        </div>
    </x-slot>

    <div>
        <div class="space-y-4">
            <form method="GET" class="card p-4 flex flex-wrap gap-3 items-end text-sm" data-live-filter>
                <div>
                    <label class="label">Bulan</label>
                    <input type="month" name="month" value="{{ $month }}" class="input !w-auto">
                    @php [$ps, $pe] = \App\Services\AttendanceDetailService::period(\Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->startOfMonth()); @endphp
                    <p class="hint mt-1">Periode {{ $ps->translatedFormat('j M') }} – {{ $pe->translatedFormat('j M Y') }} · hanya karyawan dengan aktivitas dinas, izin/cuti/sakit, atau lembur</p>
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
                    <label class="label" for="out-q">Cari</label>
                    <input id="out-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, ID karyawan, atau cabang" class="input">
                </div>
                @can('reports.export')
                    <a href="{{ route('admin.reports.outside.export', ['month' => $month, 'branch_id' => $branchId]) }}" class="btn-success">Export Excel</a>
                @endcan
                @can('reports.import')
                    <a href="{{ route('admin.reports.outside-import') }}" class="btn-secondary">Import</a>
                @endcan
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Perusahaan & cabang</th>
                            <th>Divisi, jabatan & jam kerja</th>
                            <th>Dinas</th>
                            <th>Izin & Cuti</th>
                            <th>Lembur</th>
                            @can('reports.detail')
                                <th>Aksi</th>
                            @endcan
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
                                    @if ($r['dinas_days'] > 0)
                                        <div><span class="font-semibold">{{ $r['dinas_days'] }}</span> hari</div>
                                        <div class="text-xs text-slate-500">{{ $r['dinas_trips'] }} perjalanan dinas</div>
                                    @else
                                        <span class="text-slate-400">–</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($r['leave_days'] > 0)
                                        <div><span class="font-semibold">{{ $r['leave_days'] }}</span> hari</div>
                                        <div class="text-xs text-slate-500">Cuti {{ $r['cuti_days'] ?? 0 }} · Izin {{ $r['izin_days'] ?? 0 }} · Sakit {{ $r['sakit_days'] ?? 0 }}</div>
                                    @else
                                        <span class="text-slate-400">–</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($r['overtime_count'] > 0)
                                        <div><span class="font-semibold">{{ rtrim(rtrim(number_format($r['overtime_hours'], 2), '0'), '.') ?: '0' }}</span> jam</div>
                                        <div class="text-xs text-slate-500">{{ $r['overtime_count'] }} kali lembur</div>
                                    @else
                                        <span class="text-slate-400">–</span>
                                    @endif
                                </td>
                                @can('reports.detail')
                                    <td class="whitespace-nowrap">
                                        <x-dropdown align="right" width="64">
                                            <x-slot name="trigger">
                                                <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm">
                                                    Aksi
                                                    <x-icon name="chevron" class="ms-1 inline h-3.5 w-3.5" />
                                                </button>
                                            </x-slot>
                                            <x-slot name="content">
                                                <x-dropdown-link :href="route('admin.reports.detail', ['employee' => $r['employee_id'], 'month' => $month])">Detail</x-dropdown-link>
                                                @foreach ($r['trip_submissions'] ?? [] as $t)
                                                    <x-dropdown-link :href="route('admin.reports.submission', ['type' => 'trip', 'id' => $t['id'], 'month' => $month])" :title="'Dinas ke '.$t['destination'].', '.\Illuminate\Support\Carbon::parse($t['start_date'])->translatedFormat('d M Y').' – '.\Illuminate\Support\Carbon::parse($t['end_date'])->translatedFormat('d M Y')">
                                                        Dinas: {{ $t['destination'] }}
                                                    </x-dropdown-link>
                                                @endforeach
                                                @foreach ($r['leave_submissions'] ?? [] as $l)
                                                    <x-dropdown-link :href="route('admin.reports.submission', ['type' => 'leave', 'id' => $l['id'], 'month' => $month])" :title="(\App\Models\LeaveRequest::TYPES[$l['type']] ?? $l['type']).', '.\Illuminate\Support\Carbon::parse($l['start_date'])->translatedFormat('d M Y').' – '.\Illuminate\Support\Carbon::parse($l['end_date'])->translatedFormat('d M Y')">
                                                        {{ \App\Models\LeaveRequest::TYPES[$l['type']] ?? $l['type'] }}: {{ \Illuminate\Support\Carbon::parse($l['start_date'])->translatedFormat('j M') }}
                                                    </x-dropdown-link>
                                                @endforeach
                                                @foreach ($r['overtime_submissions'] ?? [] as $o)
                                                    <x-dropdown-link :href="route('admin.reports.submission', ['type' => 'overtime', 'id' => $o['id'], 'month' => $month])" :title="'Lembur '.\Illuminate\Support\Carbon::parse($o['work_date'])->translatedFormat('d M Y').($o['spl_number'] ? ' · '.$o['spl_number'] : '')">
                                                        Lembur: {{ \Illuminate\Support\Carbon::parse($o['work_date'])->translatedFormat('j M Y') }}
                                                    </x-dropdown-link>
                                                @endforeach
                                            </x-slot>
                                        </x-dropdown>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('reports.detail') ? 7 : 6 }}" class="py-10 text-center text-slate-500">Tidak ada karyawan dengan aktivitas dinas, izin/cuti/sakit, atau lembur pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $rows])
            </div>
        </div>
    </div>
</x-app-layout>
