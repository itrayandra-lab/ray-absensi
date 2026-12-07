<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Persetujuan Absensi</h2>
    </x-slot>

    <div>
        <div class="max-w-7xl space-y-4">
            @include('admin.partials.flash')

            @if ($allDates)
                <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span>Menampilkan absen dari <b>semua tanggal</b>. Isi tanggal di filter untuk membatasi ke satu hari.</span></div>
            @endif

            {{-- Filter --}}
            <form method="GET" action="{{ route('admin.attendances.index') }}" class="card grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-6 lg:items-end" data-live-filter>
                <div>
                    <label class="label" for="att-date">Tanggal</label>
                    <input id="att-date" type="date" name="date" value="{{ $date }}" class="input">
                </div>
                @if (auth()->user()->hasAllBranchAccess())
                    <div>
                        <label class="label" for="att-branch">Cabang</label>
                        <select id="att-branch" name="branch_id" class="input">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="label" for="att-filter">Tampilkan</label>
                    <select id="att-filter" name="filter" class="input">
                        <option value="all" @selected($filter === 'all')>Semua absen</option>
                        <option value="pending" @selected($filter === 'pending')>Menunggu persetujuan</option>
                        <option value="missing" @selected($filter === 'missing')>Lupa Work Off</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="label" for="att-q">Cari</label>
                    <input id="att-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau ID karyawan" class="input">
                </div>
                <div class="flex items-end gap-2">
                    <a href="{{ route('admin.attendances.index', ['filter' => 'pending', 'semua_tanggal' => 1]) }}" class="btn-secondary whitespace-nowrap">Reset</a>
                </div>
            </form>

            {{-- Aksi massal: muncul hanya saat ada absen yang dicentang --}}
            <form id="bulk-form" method="POST" action="{{ route('admin.attendances.bulk-review') }}"
                class="sticky top-3 z-10 hidden flex-wrap items-center gap-3 rounded-2xl bg-indigo-600 px-4 py-3 text-white shadow-lg shadow-indigo-600/20">
                @csrf
                <p class="text-sm font-semibold"><span id="bulk-count" class="tabular-nums">0</span> dipilih</p>
                <input name="note" maxlength="255" class="input min-w-[12rem] flex-1 !py-1.5 text-sm" placeholder="Catatan (opsional)" aria-label="Catatan untuk aksi massal">
                <div class="flex gap-2">
                    <button name="decision" value="approved" class="rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">Setujui terpilih</button>
                    <button name="decision" value="rejected" class="rounded-lg bg-rose-500 px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600">Tolak terpilih</button>
                </div>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th class="w-10"><input type="checkbox" id="check-all" aria-label="Pilih semua" class="h-4 w-4 rounded border-slate-300 text-indigo-600"></th>
                            <th>Karyawan</th>
                            <th>Absen</th>
                            <th>Status</th>
                            <th>Persetujuan</th>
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

                                {{-- Karyawan, tanggal kerja, dan cabang --}}
                                <td>
                                    <div class="font-medium text-slate-900">{{ $a->employee->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $a->work_date->translatedFormat('d M Y') }}</div>
                                    <div class="text-xs text-slate-600">{{ $a->branch?->name ?? '-' }}</div>
                                </td>

                                {{-- Jam masuk dan pulang, foto, dan jarak dari lokasi --}}
                                <td class="whitespace-nowrap text-sm">
                                    <div>
                                        <span class="text-xs text-slate-500">Masuk</span>
                                        <span class="font-mono font-semibold">{{ $a->check_in_at?->format('H:i') ?? '--:--' }}</span>
                                        @if ($a->check_in_photo_path)<a class="link ml-1 text-xs" target="_blank" href="{{ asset('storage/'.$a->check_in_photo_path) }}">Foto</a>@endif
                                    </div>
                                    <div>
                                        <span class="text-xs text-slate-500">Pulang</span>
                                        <span class="font-mono font-semibold">{{ $a->check_out_at?->format('H:i') ?? '--:--' }}</span>
                                        @if ($a->check_out_photo_path)<a class="link ml-1 text-xs" target="_blank" href="{{ asset('storage/'.$a->check_out_photo_path) }}">Foto</a>@endif
                                    </div>
                                    <div class="mt-1 font-mono text-xs text-slate-500">
                                        {{ $a->check_in_distance_m !== null ? $a->check_in_distance_m.' m' : '-' }} / {{ $a->check_out_distance_m !== null ? $a->check_out_distance_m.' m' : '-' }}
                                    </div>
                                </td>

                                {{-- Status kehadiran, flag, dan catatan sistem --}}
                                <td class="max-w-xs">
                                    @if ($a->status === 'late') <span class="badge-amber">Terlambat</span>
                                    @elseif ($a->status === 'absent') <span class="badge-red">Alpa</span>
                                    @else <span class="badge-green">Tepat waktu</span> @endif
                                    @if ($a->flag_out_of_radius) <span class="badge-red">Di luar radius</span> @endif
                                    @if ($a->flag_missing_checkout) <span class="badge-red">Lupa Work Off</span> @endif
                                    @if ($a->approval_note)
                                        <div class="mt-1.5 line-clamp-3 text-xs text-slate-500" title="{{ $a->approval_note }}">{{ $a->approval_note }}</div>
                                    @endif
                                </td>

                                {{-- Keputusan persetujuan --}}
                                <td class="min-w-[11rem]">
                                    @if ($a->approval_status === 'pending')
                                        <span class="badge-amber">Menunggu persetujuan</span>
                                        <form method="POST" action="{{ route('admin.attendances.review', $a) }}" class="mt-2 space-y-2">
                                            @csrf
                                            <input name="note" maxlength="255" placeholder="Catatan (opsional)" class="input !py-1.5 text-xs" aria-label="Catatan">
                                            <div class="flex gap-2">
                                                <button name="decision" value="approved" class="btn-success btn-sm" data-confirm="Setujui absen ini?" data-confirm-text="Setujui">Setujui</button>
                                                <button name="decision" value="rejected" class="btn-secondary btn-sm !text-rose-700" data-confirm="Tolak absen ini?" data-confirm-text="Tolak" data-confirm-tone="danger">Tolak</button>
                                            </div>
                                        </form>
                                    @elseif ($a->approval_status === 'approved')
                                        <span class="badge-green">Disetujui</span>
                                    @elseif ($a->approval_status === 'rejected')
                                        <span class="badge-red">Ditolak</span>
                                    @else
                                        <span class="badge-slate">{{ $a->approval_status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Data tidak ditemukan. Coba gunakan filter lainnya.</td></tr>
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
            const bulk = document.getElementById('bulk-form');
            const count = document.getElementById('bulk-count');
            const picked = () => [...boxes()].filter(b => b.checked).length;

            // Bar aksi massal hanya tampil saat ada yang dipilih
            function syncBulk() {
                const n = picked();
                bulk.classList.toggle('hidden', n === 0);
                bulk.classList.toggle('flex', n > 0);
                count.textContent = n;
                if (all) all.checked = n > 0 && n === boxes().length;
            }
            all?.addEventListener('change', () => { boxes().forEach(b => b.checked = all.checked); syncBulk(); });
            document.addEventListener('change', (e) => { if (e.target.classList?.contains('row-check')) syncBulk(); });

            // Persetujuan massal: validasi, lalu konfirmasi lewat modal
            bulk?.addEventListener('submit', async (e) => {
                if (bulk.dataset.confirmed) { delete bulk.dataset.confirmed; return; }
                e.preventDefault();

                const n = picked();
                if (!n) {
                    await window.humoraConfirm({ title: 'Belum ada yang dipilih', message: 'Pilih minimal satu absen yang menunggu persetujuan.', confirmText: 'Mengerti', hideCancel: true });
                    return;
                }
                const submitter = e.submitter;
                const setujui = submitter?.value === 'approved';
                const ok = await window.humoraConfirm({
                    title: setujui ? 'Setujui absen?' : 'Tolak absen?',
                    message: `${n} absen yang dipilih akan ${setujui ? 'disetujui' : 'ditolak'}.`,
                    confirmText: setujui ? 'Setujui' : 'Tolak',
                    tone: setujui ? 'primary' : 'danger',
                });
                if (!ok) return;

                bulk.dataset.confirmed = '1';
                submitter ? bulk.requestSubmit(submitter) : bulk.requestSubmit();
            });
        })();
    </script>
</x-app-layout>
