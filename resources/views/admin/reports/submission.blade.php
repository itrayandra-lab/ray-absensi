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
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($days as $day)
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
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada hari pada rentang ini (mungkin masih tanggal ke depan).</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
