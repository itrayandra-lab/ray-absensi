<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Persetujuan Pengajuan</h2>
    </x-slot>

    @php
        $tabs = ['correction' => 'Pengajuan Absen', 'trip' => 'Dinas', 'leave' => 'Izin & Cuti', 'overtime' => 'Lembur'];
        $statusTabs = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'];
        $queryBase = array_filter(['type' => $type, 'from' => $from, 'to' => $to, 'branch_id' => $branchId, 'q' => request('q'), 'per_page' => request('per_page')], fn ($v) => $v !== null && $v !== '');
    @endphp

    <div>
        <div class="max-w-6xl space-y-4">
            @include('admin.partials.flash')

            {{-- Jenis pengajuan --}}
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis pengajuan">
                @foreach (array_intersect_key($tabs, array_flip($reviewTypes)) as $key => $label)
                    <a href="{{ route('admin.pengajuan.index', ['type' => $key]) }}" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $type === $key ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}
                        <span class="ml-1 tabular-nums {{ $type === $key ? 'text-indigo-100' : 'text-slate-400' }}">{{ $pendingCounts[$key] ?? 0 }}</span></a>
                @endforeach
            </div>

            {{-- Status: segmented control dengan jumlah --}}
            <div class="inline-flex max-w-full flex-wrap rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Status pengajuan">
                @foreach ($statusTabs as $key => $label)
                    <a href="{{ route('admin.pengajuan.index', $queryBase + ['status' => $key]) }}" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}"
                        class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $status === $key ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">{{ $label }}
                        <span class="ml-1 tabular-nums text-xs {{ $status === $key ? 'text-indigo-600' : 'text-slate-400' }}">{{ $statusCounts[$key] ?? 0 }}</span></a>
                @endforeach
            </div>

            {{-- Pencarian dan filter --}}
            <form method="GET" action="{{ route('admin.pengajuan.index') }}" class="card flex flex-wrap items-end gap-3 p-4 text-sm" data-live-filter>
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="status" value="{{ $status }}">

                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="pq-q">Cari</label>
                    <input id="pq-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau ID karyawan" class="input">
                </div>
                <div>
                    <label class="label" for="pq-from">Dari tanggal</label>
                    <input id="pq-from" type="date" name="from" value="{{ $from }}" class="input !w-auto">
                </div>
                <div>
                    <label class="label" for="pq-to">Sampai</label>
                    <input id="pq-to" type="date" name="to" value="{{ $to }}" class="input !w-auto">
                </div>
                @if ($branches->isNotEmpty())
                    <div>
                        <label class="label" for="pq-branch">Cabang</label>
                        <select id="pq-branch" name="branch_id" class="input !w-auto">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <a href="{{ route('admin.pengajuan.index', ['type' => $type, 'status' => $status]) }}" class="btn-secondary">Reset</a>
            </form>

            {{-- Aksi massal: muncul hanya saat ada pengajuan yang dicentang --}}
            <form id="bulk-form" method="POST" action="{{ route('admin.pengajuan.bulk-decide') }}"
                class="sticky top-3 z-10 hidden flex-wrap items-center justify-between gap-3 rounded-2xl bg-indigo-600 px-4 py-3 text-white shadow-lg shadow-indigo-600/20">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="note">
                <p class="text-sm font-semibold"><span id="bulk-count" class="tabular-nums">0</span> dipilih</p>
                <div class="flex gap-2">
                    <button name="decision" value="approved" class="rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">Setujui terpilih</button>
                    <button name="decision" value="rejected" class="rounded-lg bg-rose-500 px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600" data-bulk-reject>Tolak terpilih</button>
                </div>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th class="w-10"><input type="checkbox" id="check-all" aria-label="Pilih semua" class="h-4 w-4 rounded border-slate-300 text-indigo-600"></th>
                            <th>Karyawan</th>
                            <th>Cabang</th>
                            <th>Detail</th>
                            <th>Status</th>
                            <th>Keputusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            @php
                                // Cabang yang boleh dipakai karyawan: cabang utama dan cabang tambahan
                                // Koreksi: cabang saat absen pada tanggal itu. Jenis lain: cabang yang boleh dipakai karyawan
                                $cabang = $type === 'correction'
                                    ? ($attendanceBranches[$item->employee_id.'|'.$item->work_date->toDateString()] ?? '')
                                    : collect([$item->employee->branch])->merge($item->employee->permittedBranches)->filter()->unique('id')->pluck('name')->implode(', ');
                                $alasan = filled($item->reason) && trim($item->reason) !== '-' ? $item->reason : null;
                            @endphp
                            <tr class="align-top">
                                <td>
                                    @if ($item->status === 'pending')
                                        <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" class="row-check h-4 w-4 rounded border-slate-300 text-indigo-600" aria-label="Pilih pengajuan {{ $item->employee->name }}">
                                    @endif
                                </td>
                                <td>
                                    <div class="font-medium text-slate-900">{{ $item->employee->name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $item->employee->employee_code }}</div>
                                </td>
                                <td class="text-sm">
                                    @if ($cabang !== '')
                                        {{ $cabang }}
                                    @elseif ($type === 'correction')
                                        <span class="text-slate-400">Belum ada absen</span>
                                    @else
                                        <span class="text-amber-700">Belum diatur</span>
                                    @endif
                                </td>
                                <td class="max-w-md text-sm">
                                    @if ($type === 'correction')
                                        <div class="font-medium text-slate-900">{{ $item->work_date->translatedFormat('d M Y') }}</div>
                                        <div class="font-mono text-xs text-slate-600">
                                            @if ($item->claimed_check_in) Masuk {{ substr($item->claimed_check_in, 0, 5) }} @endif
                                            @if ($item->claimed_check_out) · Pulang {{ substr($item->claimed_check_out, 0, 5) }} @endif
                                        </div>
                                        @if ($alasan)<div class="mt-0.5 line-clamp-2 text-xs text-slate-500" title="{{ $alasan }}">{{ $alasan }}</div>@endif
                                        @if ($item->attachment_path)
                                            <a href="{{ asset('storage/'.$item->attachment_path) }}" target="_blank" class="link text-xs">Lihat lampiran</a>
                                        @endif
                                    @elseif ($type === 'overtime')
                                        <div class="font-medium text-slate-900">{{ $item->work_date->translatedFormat('d M Y') }}</div>
                                        <div class="font-mono text-xs text-slate-600">{{ substr($item->start_time, 0, 5) }}–{{ substr($item->end_time, 0, 5) }} · {{ rtrim(rtrim(number_format((float) $item->hours, 2), '0'), '.') }} jam</div>
                                        @if ($alasan)<div class="mt-0.5 line-clamp-2 text-xs text-slate-500" title="{{ $alasan }}">{{ $alasan }}</div>@endif
                                    @elseif ($type === 'trip')
                                        <div class="font-medium text-slate-900">{{ $item->destination }}</div>
                                        <div class="text-xs text-slate-600">{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
                                        @if ($alasan)<div class="mt-0.5 line-clamp-2 text-xs text-slate-500" title="{{ $alasan }}">{{ $alasan }}</div>@endif
                                    @else
                                        <div class="font-medium text-slate-900">{{ \App\Models\LeaveRequest::TYPES[$item->type] ?? $item->type }}</div>
                                        <div class="text-xs text-slate-600">{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
                                        @if ($alasan)<div class="mt-0.5 line-clamp-2 text-xs text-slate-500" title="{{ $alasan }}">{{ $alasan }}</div>@endif
                                        @if ($item->attachment_path)
                                            <a href="{{ asset('storage/'.$item->attachment_path) }}" target="_blank" class="link text-xs">Lihat lampiran</a>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="whitespace-nowrap {{ ['pending' => 'badge-amber', 'approved' => 'badge-green', 'rejected' => 'badge-red'][$item->status] }}">{{ __('humora.status.approval.'.$item->status) }}</span>
                                    @if ($item->reviewed_note)<div class="mt-1 text-xs text-slate-500">{{ $item->reviewed_note }}</div>@endif
                                </td>
                                <td>
                                    @if ($item->status === 'pending')
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('admin.pengajuan.decide', [$type, $item->id]) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <button class="btn-success btn-sm" data-confirm="Setujui pengajuan ini?" data-confirm-text="Setujui">Setujui</button>
                                            </form>
                                            <form id="reject-{{ $item->id }}" method="POST" action="{{ route('admin.pengajuan.decide', [$type, $item->id]) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="rejected">
                                                <input type="hidden" name="note">
                                                <button type="button" class="btn-secondary btn-sm !text-rose-700" data-reject-form="reject-{{ $item->id }}">Tolak</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Data tidak ditemukan. Coba gunakan filter lainnya.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $items])
            </div>
        </div>
    </div>

    {{-- Jendela alasan penolakan, dipakai tombol Tolak per baris dan Tolak terpilih --}}
    <dialog id="note-dialog" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/40">
        <form id="note-form" method="dialog" class="space-y-4 p-5">
            <h3 class="text-base font-semibold text-slate-900">Alasan penolakan</h3>
            <textarea id="note-input" rows="3" required class="input" placeholder="Contoh: dokumen tidak lengkap"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" id="note-cancel" class="btn-secondary">Batal</button>
                <button class="btn-danger">Tolak pengajuan</button>
            </div>
        </form>
    </dialog>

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

            const dialog = document.getElementById('note-dialog');
            const noteInput = document.getElementById('note-input');
            let pending = null; // { form, submitter } yang menunggu alasan

            function askNote(form, submitter) {
                pending = { form, submitter };
                noteInput.value = '';
                dialog.showModal();
                noteInput.focus();
            }

            document.getElementById('note-cancel').addEventListener('click', () => dialog.close());
            document.getElementById('note-form').addEventListener('submit', (e) => {
                e.preventDefault();
                const note = noteInput.value.trim();
                if (!note || !pending) return;
                pending.form.note.value = note;
                dialog.close();
                pending.submitter ? pending.form.requestSubmit(pending.submitter) : pending.form.requestSubmit();
            });

            // Tombol Tolak per baris
            document.querySelectorAll('[data-reject-form]').forEach((btn) =>
                btn.addEventListener('click', () => askNote(document.getElementById(btn.dataset.rejectForm), null)));

            // Persetujuan massal: validasi, alasan tolak, lalu konfirmasi lewat modal
            bulk.addEventListener('submit', async (e) => {
                if (bulk.dataset.confirmed) { delete bulk.dataset.confirmed; return; }
                e.preventDefault();

                const n = picked();
                if (!n) {
                    await window.humoraConfirm({ title: 'Belum ada yang dipilih', message: 'Pilih minimal satu pengajuan yang menunggu.', confirmText: 'Mengerti', hideCancel: true });
                    return;
                }
                const submitter = e.submitter;
                if (submitter?.value === 'rejected' && !bulk.note.value) { askNote(bulk, submitter); return; }

                const setujui = submitter?.value === 'approved';
                const ok = await window.humoraConfirm({
                    title: setujui ? 'Setujui pengajuan?' : 'Tolak pengajuan?',
                    message: `${n} pengajuan yang dipilih akan ${setujui ? 'disetujui' : 'ditolak'}.`,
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
