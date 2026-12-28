<x-app-layout>
    @php
        $titles = ['trip' => 'Pengajuan Dinas', 'leave' => 'Pengajuan Izin & Cuti', 'overtime' => 'Pengajuan Lembur'];
        $statusLabels = ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $rangeLabel = $type === 'overtime'
            ? $submission->work_date->translatedFormat('l, d F Y')
            : $submission->start_date->translatedFormat('d M Y').' – '.$submission->end_date->translatedFormat('d M Y');
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">{{ $titles[$type] }}</h2>
                <p class="text-sm text-slate-500">{{ $employee->name }} · <span class="font-mono">{{ $employee->employee_code }}</span></p>
            </div>
            <div class="flex gap-2">
                @if (! empty($ownBackUrl))
                    {{-- Dibuka karyawan dari riwayatnya sendiri: kembali ke riwayat, bukan halaman admin --}}
                    <a href="{{ $ownBackUrl }}" class="btn-secondary">Kembali ke Riwayat</a>
                @else
                    <a href="{{ route('admin.reports.outside', ['month' => $backMonth]) }}" class="btn-secondary">Rekap Diluar Jam Kerja</a>
                    <a href="{{ route('admin.reports.detail', ['employee' => $employee, 'month' => $monthLabel, 'filter' => $detailFilter]) }}" class="btn-primary">Lihat di Detail Absensi</a>
                @endif
            </div>
        </div>
    </x-slot>

    <div>
        <div class="space-y-4">
            {{-- Data pengajuan --}}
            <section class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-800">Data Pengajuan</h3>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $submission->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($submission->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                        {{ $statusLabels[$submission->status] ?? $submission->status }}
                    </span>
                </div>

                <dl class="mt-4 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Karyawan</dt>
                        <dd class="text-right font-medium">{{ $employee->name }} ({{ $employee->employee_code }})</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">{{ $type === 'overtime' ? 'Tanggal' : 'Periode' }}</dt>
                        <dd class="text-right font-medium">{{ $rangeLabel }}</dd>
                    </div>

                    @if ($type === 'trip')
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Tujuan</dt>
                            <dd class="text-right font-medium">{{ $submission->destination }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Total hari</dt>
                            <dd class="text-right font-medium">{{ $submission->start_date->diffInDays($submission->end_date) + 1 }} hari</dd>
                        </div>
                    @endif

                    @if ($type === 'leave')
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Jenis</dt>
                            <dd class="text-right font-medium">{{ \App\Models\LeaveRequest::TYPES[$submission->type] ?? $submission->type }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Total hari</dt>
                            <dd class="text-right font-medium">{{ $submission->start_date->diffInDays($submission->end_date) + 1 }} hari</dd>
                        </div>
                    @endif

                    @if ($type === 'overtime')
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Jam lembur</dt>
                            <dd class="text-right font-medium tabular-nums">{{ substr($submission->start_time, 0, 5) }}–{{ substr($submission->end_time, 0, 5) }} ({{ rtrim(rtrim(number_format($submission->hours, 2), '0'), '.') }} jam)</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Nomor SPL</dt>
                            <dd class="text-right font-medium">{{ $submission->spl_number ?: '–' }}</dd>
                        </div>
                    @endif

                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Disetujui oleh</dt>
                        <dd class="text-right font-medium">{{ $submission->reviewer?->name ?? '–' }}{{ $submission->reviewed_at ? ' · '.$submission->reviewed_at->translatedFormat('d M Y H:i') : '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Tanggal pengajuan</dt>
                        <dd class="text-right font-medium">{{ $submission->created_at->translatedFormat('d M Y H:i') }}</dd>
                    </div>

                    @if ($submission->reason)
                        <div class="border-b border-slate-100 pb-2 sm:col-span-2">
                            <dt class="text-slate-500">Alasan</dt>
                            <dd class="mt-1 font-medium">{{ $submission->reason }}</dd>
                        </div>
                    @endif
                    @if ($submission->reviewed_note)
                        <div class="border-b border-slate-100 pb-2 sm:col-span-2">
                            <dt class="text-slate-500">Catatan reviewer</dt>
                            <dd class="mt-1 font-medium">{{ $submission->reviewed_note }}</dd>
                        </div>
                    @endif
                    @if ($type === 'leave' && $submission->attachment_path)
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Lampiran</dt>
                            <dd class="text-right"><a class="link font-medium" target="_blank" href="{{ asset('storage/'.$submission->attachment_path) }}">Lihat lampiran</a></dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Hari-hari terkait pengajuan ini --}}
            <section class="card overflow-x-auto">
                <div class="p-5 pb-3">
                    <h3 class="font-semibold text-slate-800">Detail Hari {{ $type === 'trip' ? 'Dinas' : ($type === 'leave' ? 'Izin & Cuti' : 'Lembur') }}</h3>
                    <p class="hint mt-1">{{ $rangeLabel }}</p>
                </div>
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kehadiran</th>
                            <th>Jam masuk</th>
                            <th>Jam pulang</th>
                            <th class="text-right">Durasi (jam)</th>
                            <th>Lembur</th>
                            @if ($type === 'leave' && $submission->status === 'approved' && count($days) > 1)
                                <th></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($days as $index => $day)
                            <tr>
                                <td class="whitespace-nowrap">{{ $day['date']->translatedFormat('D, d M Y') }}</td>
                                <td class="font-medium">{{ $day['kehadiran'] }}</td>
                                <td class="tabular-nums">{{ $day['in'] ?? '–' }}</td>
                                <td class="tabular-nums">{{ $day['out'] ?? '–' }}</td>
                                <td class="text-right tabular-nums">{{ $day['duration'] !== null ? number_format($day['duration'], 2) : '–' }}</td>
                                <td class="whitespace-nowrap text-xs">
                                    @if ($day['ot_hours'] > 0)
                                        <span class="font-semibold">{{ $day['ot_in'] }}–{{ $day['ot_out'] }}</span>
                                        <span class="text-slate-500">({{ rtrim(rtrim(number_format($day['ot_hours'], 2), '0'), '.') }} jam)</span>
                                    @else
                                        –
                                    @endif
                                </td>
                                @if ($type === 'leave' && $submission->status === 'approved' && count($days) > 1)
                                    <td class="text-right">
                                        @if ($index === 0 || $index === count($days) - 1)
                                            <button type="button" 
                                                    onclick="openRemoveDateModal('{{ $day['date']->format('Y-m-d') }}', '{{ $day['date']->translatedFormat('D, d M Y') }}')"
                                                    class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                                                Hapus/Update
                                            </button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $type === 'leave' && $submission->status === 'approved' && count($days) > 1 ? '7' : '6' }}" class="py-10 text-center text-slate-500">Tidak ada hari pada rentang ini (mungkin masih tanggal ke depan).</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>

    {{-- Modal Hapus Tanggal --}}
    <div id="removeDateModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" onclick="if(event.target === this) closeRemoveDateModal()">
        <div class="bg-white rounded-2xl shadow-xl max-w-md w-full" onclick="event.stopPropagation()">
            <form method="POST" action="{{ route('admin.reports.submission.remove-date', ['type' => $type, 'id' => $id]) }}" id="removeDateForm">
                @csrf @method('DELETE')
                <input type="hidden" name="date" id="removeDate">
                <input type="hidden" name="month" value="{{ $backMonth }}">
                
                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-slate-900">Hapus/Update Tanggal dari Pengajuan</h3>
                            <p class="mt-2 text-sm text-slate-600">
                                Tanggal <strong id="removeDateLabel"></strong> akan dihapus dari pengajuan <strong>{{ \App\Models\LeaveRequest::TYPES[$submission->type] ?? $submission->type }}</strong>.
                            </p>
                            <p class="mt-2 text-sm text-slate-600">
                                Pilih status kehadiran untuk tanggal ini setelah dihapus dari pengajuan:
                            </p>
                            
                            <div class="mt-4 space-y-3">
                                <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-lg cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="new_status" value="alpha" class="mt-0.5" required>
                                    <div>
                                        <div class="font-medium text-slate-900">Tidak Hadir</div>
                                        <div class="text-xs text-slate-500">Tanggal ini dihitung sebagai tidak hadir (alpha)</div>
                                    </div>
                                </label>
                                
                                <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-lg cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="new_status" value="present" class="mt-0.5">
                                    <div>
                                        <div class="font-medium text-slate-900">Hadir</div>
                                        <div class="text-xs text-slate-500">Karyawan sebenarnya hadir/masuk kerja</div>
                                    </div>
                                </label>
                                
                                <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-lg cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="new_status" value="delete" class="mt-0.5">
                                    <div>
                                        <div class="font-medium text-slate-900">Hapus Data Absensi</div>
                                        <div class="text-xs text-slate-500">Hapus record attendance untuk tanggal ini (jika ada)</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3 px-6 py-4 bg-slate-50 rounded-b-2xl">
                    <button type="button" onclick="closeRemoveDateModal()" class="btn-secondary flex-1">Batal</button>
                    <button type="submit" class="btn-primary flex-1 bg-blue-600 hover:bg-blue-700">Proses</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRemoveDateModal(date, label) {
            document.getElementById('removeDate').value = date;
            document.getElementById('removeDateLabel').textContent = label;
            document.getElementById('removeDateModal').classList.remove('hidden');
            // Reset radio selection
            document.querySelectorAll('input[name="new_status"]').forEach(radio => radio.checked = false);
        }

        function closeRemoveDateModal() {
            document.getElementById('removeDateModal').classList.add('hidden');
        }

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeRemoveDateModal();
        });
    </script>
</x-app-layout>
