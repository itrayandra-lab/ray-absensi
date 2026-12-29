<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Log Absensi</h2>
                <p class="text-sm text-slate-500">Catatan absen karyawan. Tiap baris adalah satu hari absen dengan jam masuk dan pulang.</p>
            </div>
            @can('attendance.logs.export')
                <a href="{{ route('admin.logs.export', request()->query()) }}" class="btn-secondary btn-sm">Export Excel</a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-5">
        @include('admin.partials.flash')

        <form method="GET" class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" data-live-filter>
            <div>
                <label class="label">Dari</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="input">
            </div>
            <div>
                <label class="label">Sampai</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="input">
            </div>
            @if (auth()->user()->hasAllBranchAccess())
                <div>
                    <label class="label">Cabang</label>
                    <select name="branch_id" class="input">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="label">Status</label>
                <select name="status" class="input">
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Cari karyawan</label>
                <input id="log-q" type="search" name="q" value="{{ $q }}" placeholder="Nama atau ID karyawan" class="input">
            </div>
        </form>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Informasi absen</th>
                        <th>Absen</th>
                        <th>Status & durasi kerja</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap">{{ $log->work_date->translatedFormat('d M Y') }}</td>
                            <td>
                                <div class="font-medium">{{ $log->employee->name }}</div>
                                <div class="text-xs text-slate-500">{{ $log->branch?->name ?? '-' }}</div>
                            </td>
                            <td class="whitespace-nowrap text-sm">
                                <div>
                                    <span class="text-xs text-slate-500">Masuk</span>
                                    @if ($log->check_in_at)
                                        <span class="font-mono font-semibold">{{ $log->check_in_at->format('H:i') }}</span>
                                        @if ($log->check_in_distance_m !== null) <span class="text-xs text-slate-500">· {{ $log->check_in_distance_m }} m</span> @endif
                                        @if ($log->check_in_photo_path) <a href="{{ asset('storage/'.$log->check_in_photo_path) }}" target="_blank" class="link text-xs">Foto</a> @endif
                                    @else
                                        <span class="text-slate-300">--:--</span>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-xs text-slate-500">Pulang</span>
                                    @if ($log->check_out_at)
                                        <span class="font-mono font-semibold">{{ $log->check_out_at->format('H:i') }}</span>
                                        @if ($log->check_out_distance_m !== null) <span class="text-xs text-slate-500">· {{ $log->check_out_distance_m }} m</span> @endif
                                        @if ($log->check_out_photo_path) <a href="{{ asset('storage/'.$log->check_out_photo_path) }}" target="_blank" class="link text-xs">Foto</a> @endif
                                    @else
                                        <span class="text-slate-300">--:--</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @php
                                    $statusText = match ($log->status) {
                                        \App\Models\Attendance::STATUS_LATE => ['Terlambat', 'text-amber-700 bg-amber-50'],
                                        \App\Models\Attendance::STATUS_DINAS => ['Dinas', 'text-sky-700 bg-sky-50'],
                                        default => ['Tepat waktu', 'text-emerald-700 bg-emerald-50'],
                                    };
                                    $rule = $log->employee->workSchedule?->dayRule($log->work_date->dayOfWeekIso);
                                    $isHoliday = ($holidays ?? collect())->contains(fn ($h) => $h->date->isSameDay($log->work_date)
                                        && ($h->branch_id === null || $h->branch_id === $log->branch_id));
                                    $isDayOff = $log->employee->workSchedule && ($isHoliday || ! $rule);
                                    $ot = ($overtimes ?? collect())->get($log->employee_id.'|'.$log->work_date->toDateString());
                                @endphp
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusText[1] }}">{{ $statusText[0] }}</span>
                                @if ($isDayOff)
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold text-indigo-700 bg-indigo-50">Day Off</span>
                                @endif
                                @if ($log->check_in_at && $log->check_out_at && $log->check_out_at->gte($log->check_in_at))
                                    @php $menit = (int) $log->check_in_at->diffInMinutes($log->check_out_at); @endphp
                                    <div class="mt-1 font-mono text-xs text-slate-600">Kerja {{ intdiv($menit, 60) }}j {{ str_pad($menit % 60, 2, '0', STR_PAD_LEFT) }}m</div>
                                @endif
                                @if ($ot)
                                    <div class="mt-1 font-mono text-xs text-violet-700">Lembur {{ rtrim(rtrim(number_format($ot['hours'], 2), '0'), '.') }} jam{{ $ot['start'] ? ' · '.$ot['start'].'–'.$ot['end'] : '' }}</div>
                                    @if ($ot['spl'])
                                        <div class="text-[11px] text-slate-500">{{ $ot['spl'] }}</div>
                                    @endif
                                @endif
                                <div class="mt-1 max-w-xs text-xs">
                                @if ($log->flag_out_of_radius) <div class="text-rose-600">Di luar radius</div> @endif
                                @if ($log->flag_missing_checkout) <div class="text-rose-600">Lupa Work Off</div> @endif
                                @if ($log->approval_status === 'pending')
                                    <div class="text-amber-700">Menunggu persetujuan</div>
                                @elseif ($log->approval_status === 'rejected')
                                    <div class="text-rose-600">Ditolak</div>
                                @endif
                                @if ($log->approval_note)
                                    <div class="text-slate-500">{{ $log->approval_note }}</div>
                                @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                @if ($log->approval_status === 'pending')
                                    <div class="mb-2 flex justify-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.attendances.review', $log) }}">
                                            @csrf
                                            <button name="decision" value="approved" class="btn-primary !px-2.5 !py-1.5 !text-xs">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.attendances.review', $log) }}">
                                            @csrf
                                            <button name="decision" value="rejected" class="btn-secondary !px-2.5 !py-1.5 !text-xs">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                                @can('attendance.logs.edit')
                                    <a href="{{ route('admin.logs.edit', ['attendance' => $log->id] + request()->only(['from', 'to', 'branch_id', 'status', 'q'])) }}" class="link">Edit</a>
                                    @if ($log->edited_at)
                                        <div class="text-[11px] text-amber-700">Diedit {{ $log->edited_at->format('d M H:i') }}</div>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Data tidak ditemukan. Coba gunakan filter lainnya.</td></tr>
                    @endforelse
                </tbody>
            </table>
                @include('admin.partials.list-footer', ['rows' => $logs])
        </div>
    </div>
</x-app-layout>
