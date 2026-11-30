<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Persetujuan Pengajuan</h2>
    </x-slot>

    @php
        $tabs = ['correction' => 'Koreksi absen', 'trip' => 'Dinas', 'leave' => 'Izin / cuti / sakit'];
        $statusTabs = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'];
    @endphp

    <div>
        <div class="max-w-6xl space-y-4">
            @include('admin.partials.flash')

            <div class="flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.pengajuan.index', ['type' => $key, 'status' => $status]) }}"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $type === $key ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($statusTabs as $key => $label)
                    <a href="{{ route('admin.pengajuan.index', ['type' => $type, 'status' => $key]) }}"
                        class="rounded-full px-3 py-1 text-xs font-semibold transition {{ $status === $key ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $label }}</a>
                @endforeach
            </div>

            @include('admin.partials.list-toolbar', [
                'placeholder' => 'Cari nama atau ID karyawan',
                'hidden' => ['type' => $type, 'status' => $status],
            ])

            {{-- Persetujuan massal: centang beberapa pengajuan lalu setujui atau tolak sekaligus --}}
            <form id="bulk-form" method="POST" action="{{ route('admin.pengajuan.bulk-decide') }}" class="card flex flex-wrap items-end gap-3 p-4">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="min-w-[14rem] flex-1">
                    <label class="label">Catatan (wajib bila menolak)</label>
                    <input name="note" class="input" placeholder="Contoh: dokumen tidak lengkap">
                </div>
                <button name="decision" value="approved" class="btn-success" data-bulk-confirm="Setujui pengajuan yang dipilih?">Setujui terpilih</button>
                <button name="decision" value="rejected" class="btn-danger" data-bulk-reject>Tolak terpilih</button>
                <p class="w-full text-xs text-slate-500">Centang pengajuan yang menunggu di tabel. Pengajuan yang sudah diputuskan tidak bisa dipilih.</p>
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
                            <tr class="align-top">
                                <td>
                                    @if ($item->status === 'pending')
                                        <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" class="row-check h-4 w-4 rounded border-slate-300 text-indigo-600" aria-label="Pilih pengajuan {{ $item->employee->name }}">
                                    @endif
                                </td>
                                <td>
                                    <div class="font-medium">{{ $item->employee->name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $item->employee->employee_code }}</div>
                                </td>
                                <td>{{ $item->employee->branch?->name ?? '-' }}</td>
                                <td class="max-w-md text-sm">
                                    @if ($type === 'correction')
                                        <div class="font-medium">{{ $item->work_date->translatedFormat('d M Y') }}</div>
                                        <div>
                                            @if ($item->claimed_check_in) Masuk {{ substr($item->claimed_check_in, 0, 5) }} @endif
                                            @if ($item->claimed_check_out) · Pulang {{ substr($item->claimed_check_out, 0, 5) }} @endif
                                        </div>
                                        <div class="text-slate-600">{{ $item->reason }}</div>
                                        @if ($item->attachment_path)
                                            <a href="{{ asset('storage/'.$item->attachment_path) }}" target="_blank" class="link text-xs">Lihat lampiran</a>
                                        @endif
                                    @elseif ($type === 'trip')
                                        <div class="font-medium">{{ $item->destination }}</div>
                                        <div>{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
                                        <div class="text-slate-600">{{ $item->reason }}</div>
                                    @else
                                        <div class="font-medium">{{ \App\Models\LeaveRequest::TYPES[$item->type] ?? $item->type }}</div>
                                        <div>{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
                                        <div class="text-slate-600">{{ $item->reason }}</div>
                                        @if ($item->attachment_path)
                                            <a href="{{ asset('storage/'.$item->attachment_path) }}" target="_blank" class="link text-xs">Lihat lampiran</a>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="{{ ['pending' => 'badge-amber', 'approved' => 'badge-green', 'rejected' => 'badge-red'][$item->status] }}">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$item->status] }}</span>
                                    @if ($item->reviewed_note)<div class="text-xs text-slate-500">{{ $item->reviewed_note }}</div>@endif
                                </td>
                                <td>
                                    @if ($item->status === 'pending')
                                        <form method="POST" action="{{ route('admin.pengajuan.decide', [$type, $item->id]) }}" class="space-y-2">
                                            @csrf
                                            <input name="note" placeholder="Catatan (wajib bila menolak)" class="input">
                                            <div class="flex gap-2">
                                                <button name="decision" value="approved" class="btn-success btn-sm">Setujui</button>
                                                <button name="decision" value="rejected" class="btn-danger btn-sm" onclick="if(!this.form.note.value.trim()){ this.form.note.focus(); this.form.note.placeholder='Isi alasan penolakan'; return false; }">Tolak</button>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada pengajuan pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $items])
            </div>
        </div>
    </div>

    <script>
        (function () {
            const all = document.getElementById('check-all');
            const boxes = () => document.querySelectorAll('.row-check');
            all?.addEventListener('change', () => boxes().forEach(b => b.checked = all.checked));

            const form = document.getElementById('bulk-form');
            form?.addEventListener('submit', (e) => {
                const picked = [...boxes()].filter(b => b.checked).length;
                if (!picked) { e.preventDefault(); alert('Pilih minimal satu pengajuan yang menunggu.'); return; }
                const submitter = e.submitter;
                if (submitter?.value === 'rejected' && !form.note.value.trim()) {
                    e.preventDefault(); form.note.focus(); form.note.placeholder = 'Isi alasan penolakan'; return;
                }
                if (submitter?.dataset.bulkConfirm && !confirm(submitter.dataset.bulkConfirm.replace('?', ` (${picked} pengajuan)?`))) {
                    e.preventDefault();
                }
            });
        })();
    </script>
</x-app-layout>
