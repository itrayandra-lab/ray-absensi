<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Log Absensi</h2>
            <p class="text-sm text-slate-500">Catatan absen karyawan. Tiap baris adalah satu hari absen dengan jam masuk dan pulang.</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        @include('admin.partials.flash')

        <form method="GET" class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div>
                <label class="label">Dari</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="input">
            </div>
            <div>
                <label class="label">Sampai</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="input">
            </div>
            @unless (auth()->user()->role === \App\Models\User::ROLE_BRANCH_ADMIN)
                <div>
                    <label class="label">Cabang</label>
                    <select name="branch_id" class="input">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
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
                <input type="search" name="q" value="{{ $q }}" placeholder="Nama atau NIK" class="input">
            </div>
            <div>
                <button class="btn-primary w-full">Tampilkan</button>
            </div>
        </form>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Cabang</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap">{{ $log->work_date->translatedFormat('d M Y') }}</td>
                            <td>
                                <div class="font-medium">{{ $log->employee->name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $log->employee->employee_code }} · {{ $log->employee->company_name ?? '-' }}</div>
                            </td>
                            <td>{{ $log->branch?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($log->check_in_at)
                                    <span class="font-mono font-semibold">{{ $log->check_in_at->format('H:i') }}</span>
                                    <div class="text-xs text-slate-500">{{ $log->check_in_distance_m !== null ? $log->check_in_distance_m.' m dari lokasi' : '' }}</div>
                                    @if ($log->check_in_photo_path)
                                        <a href="{{ asset('storage/'.$log->check_in_photo_path) }}" target="_blank" class="link text-xs">Lihat foto</a>
                                    @endif
                                @else
                                    <span class="text-slate-300">--:--</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($log->check_out_at)
                                    <span class="font-mono font-semibold">{{ $log->check_out_at->format('H:i') }}</span>
                                    <div class="text-xs text-slate-500">{{ $log->check_out_distance_m !== null ? $log->check_out_distance_m.' m dari lokasi' : '' }}</div>
                                    @if ($log->check_out_photo_path)
                                        <a href="{{ asset('storage/'.$log->check_out_photo_path) }}" target="_blank" class="link text-xs">Lihat foto</a>
                                    @endif
                                @else
                                    <span class="text-slate-300">--:--</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $statusText = match ($log->status) {
                                        \App\Models\Attendance::STATUS_LATE => ['Terlambat', 'text-amber-700 bg-amber-50'],
                                        \App\Models\Attendance::STATUS_DINAS => ['Dinas', 'text-sky-700 bg-sky-50'],
                                        default => ['Tepat waktu', 'text-emerald-700 bg-emerald-50'],
                                    };
                                @endphp
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusText[1] }}">{{ $statusText[0] }}</span>
                            </td>
                            <td class="max-w-xs text-xs">
                                @if ($log->flag_out_of_radius) <div class="text-rose-600">Di luar radius</div> @endif
                                @if ($log->flag_missing_checkout) <div class="text-rose-600">Lupa check-out</div> @endif
                                @if ($log->approval_status === 'pending')
                                    <div class="text-amber-700">Menunggu review</div>
                                @elseif ($log->approval_status === 'rejected')
                                    <div class="text-rose-600">Ditolak</div>
                                @endif
                                @if ($log->approval_note)
                                    <div class="text-slate-500">{{ $log->approval_note }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                @if ($log->approval_status === 'pending')
                                    <div class="mb-2 flex justify-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.attendances.review', $log) }}">
                                            @csrf
                                            <button name="decision" value="approved" class="btn-primary !px-2.5 !py-1.5 !text-xs">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.attendances.review', $log) }}">
                                            @csrf
                                            <button name="decision" value="rejected" class="btn-secondary !px-2.5 !py-1.5 !text-xs">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                                @if (auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN)
                                    <a href="{{ route('admin.logs.edit', ['attendance' => $log->id] + request()->only(['from', 'to', 'branch_id', 'status', 'q'])) }}" class="link">Edit</a>
                                    @if ($log->edited_at)
                                        <div class="text-[11px] text-amber-700">Diedit {{ $log->edited_at->format('d M H:i') }}</div>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Tidak ada log absensi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $logs->links() }}</div>
    </div>
</x-app-layout>
