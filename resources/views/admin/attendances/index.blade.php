<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Review Absensi</h2>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4">
            @include('admin.partials.flash')

            <form method="GET" class="card p-4 flex flex-wrap gap-3 items-end text-sm">
                <div>
                    <label class="label">Tanggal</label>
                    <input type="date" name="date" value="{{ $date }}" class="input !w-auto">
                </div>
                @unless (auth()->user()->role === \App\Models\User::ROLE_BRANCH_ADMIN)
                    <div>
                        <label class="label">Cabang</label>
                        <select name="branch_id" class="input !w-auto">
                            <option value="">Semua</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                <div>
                    <label class="label">Filter</label>
                    <select name="filter" class="input !w-auto">
                        <option value="all" @selected($filter === 'all')>Semua</option>
                        <option value="pending" @selected($filter === 'pending')>Menunggu review</option>
                        <option value="missing" @selected($filter === 'missing')>Lupa check-out</option>
                    </select>
                </div>
                <button class="btn-dark">Tampilkan</button>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Cabang</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                            <th>Jarak</th>
                            <th>Flag</th>
                            <th>Approval</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $a)
                            <tr class="align-top">
                                <td>{{ $a->employee->name }}</td>
                                <td>{{ $a->branch->name }}</td>
                                <td>
                                    {{ $a->check_in_at?->format('H:i') ?? '-' }}
                                    @if ($a->check_in_photo_path)
                                        <a class="link text-xs block" target="_blank" href="{{ asset('storage/'.$a->check_in_photo_path) }}">Foto</a>
                                    @endif
                                </td>
                                <td>
                                    {{ $a->check_out_at?->format('H:i') ?? '-' }}
                                    @if ($a->check_out_photo_path)
                                        <a class="link text-xs block" target="_blank" href="{{ asset('storage/'.$a->check_out_photo_path) }}">Foto</a>
                                    @endif
                                </td>
                                <td>
                                    @if ($a->status === 'late') <span class="badge-amber">Terlambat</span>
                                    @elseif ($a->status === 'absent') <span class="badge-red">Alpha</span>
                                    @else <span class="badge-green">Tepat waktu</span> @endif
                                </td>
                                <td>
                                    In: {{ $a->check_in_distance_m !== null ? $a->check_in_distance_m.' m' : '-' }}<br>
                                    Out: {{ $a->check_out_distance_m !== null ? $a->check_out_distance_m.' m' : '-' }}
                                </td>
                                <td class="space-y-1 whitespace-nowrap">
                                    @if ($a->flag_out_of_radius) <span class="badge-red">Di luar radius</span> @endif
                                    @if ($a->flag_missing_checkout) <span class="badge-red">Lupa check-out</span> @endif
                                </td>
                                <td>
                                    @if ($a->approval_status === 'pending') <span class="badge-amber">Menunggu</span>
                                    @elseif ($a->approval_status === 'approved') <span class="badge-green">Disetujui</span>
                                    @elseif ($a->approval_status === 'rejected') <span class="badge-red">Ditolak</span>
                                    @else <span class="badge-slate">{{ $a->approval_status }}</span> @endif
                                    @if ($a->approval_note)<div class="text-xs text-slate-500 max-w-xs">{{ $a->approval_note }}</div>@endif
                                    @if ($a->approval_status === 'pending')
                                        <form method="POST" action="{{ route('admin.attendances.review', $a) }}" class="mt-2 space-y-2">
                                            @csrf
                                            <input name="note" placeholder="Catatan (opsional)" class="input">
                                            <div class="flex gap-2">
                                            <button name="decision" value="approved" class="btn-success btn-sm">Setujui</button>
                                            <button name="decision" value="rejected" class="btn-danger btn-sm">Tolak</button>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-10 text-center text-slate-500">Tidak ada absensi pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
