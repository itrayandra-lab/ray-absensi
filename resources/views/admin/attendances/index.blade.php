<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Review Absensi</h2>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4">
            @include('admin.partials.flash')

            <form method="GET" class="card p-4 flex flex-wrap gap-3 items-end text-sm" data-live-filter>
                <div>
                    <label class="label">Tanggal</label>
                    <input type="date" name="date" value="{{ $date }}" class="input !w-auto">
                </div>
                @if (auth()->user()->hasAllBranchAccess())
                    <div>
                        <label class="label">Cabang</label>
                        <select name="branch_id" class="input !w-auto">
                            <option value="">Semua</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="label">Filter</label>
                    <select name="filter" class="input !w-auto">
                        <option value="all" @selected($filter === 'all')>Semua</option>
                        <option value="pending" @selected($filter === 'pending')>Menunggu review</option>
                        <option value="missing" @selected($filter === 'missing')>Lupa check-out</option>
                    </select>
                </div>
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="att-q">Cari</label>
                    <input id="att-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau ID karyawan" class="input">
                </div>
                @include('admin.partials.per-page-select')
            </form>

            {{-- Persetujuan massal untuk absen yang masih menunggu review --}}
            <form id="bulk-form" method="POST" action="{{ route('admin.attendances.bulk-review') }}" class="card flex flex-wrap items-end gap-3 p-4">
                @csrf
                <div class="min-w-[14rem] flex-1">
                    <label class="label">Catatan (opsional)</label>
                    <input name="note" class="input" placeholder="Contoh: sesuai izin lapangan">
                </div>
                <button name="decision" value="approved" class="btn-success" data-bulk-confirm="Setujui absen yang dipilih?">Setujui terpilih</button>
                <button name="decision" value="rejected" class="btn-danger" data-bulk-confirm="Tolak absen yang dipilih?">Tolak terpilih</button>
                <p class="w-full text-xs text-slate-500">Centang absen yang menunggu review di tabel. Absen yang sudah diputuskan tidak bisa dipilih.</p>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th class="w-10"><input type="checkbox" id="check-all" aria-label="Pilih semua" class="h-4 w-4 rounded border-slate-300 text-indigo-600"></th>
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
                                <td>
                                    @if ($a->approval_status === 'pending')
                                        <input type="checkbox" name="ids[]" value="{{ $a->id }}" form="bulk-form" class="row-check h-4 w-4 rounded border-slate-300 text-indigo-600" aria-label="Pilih absen {{ $a->employee->name }}">
                                    @endif
                                </td>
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
                            <tr><td colspan="9" class="py-10 text-center text-slate-500">Tidak ada absensi pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $attendances])
            </div>
        </div>
    </div>

    <script>
        (function () {
            const all = document.getElementById('check-all');
            const boxes = () => document.querySelectorAll('.row-check');
            all?.addEventListener('change', () => boxes().forEach(b => b.checked = all.checked));

            document.getElementById('bulk-form')?.addEventListener('submit', (e) => {
                const picked = [...boxes()].filter(b => b.checked).length;
                if (!picked) { e.preventDefault(); alert('Pilih minimal satu absen yang menunggu review.'); return; }
                const submitter = e.submitter;
                if (submitter?.dataset.bulkConfirm && !confirm(submitter.dataset.bulkConfirm.replace('?', ` (${picked} absen)?`))) {
                    e.preventDefault();
                }
            });
        })();
    </script>
</x-app-layout>
