<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Detail Absensi</h2>
                <p class="text-sm text-slate-500">{{ $employee->name }} · <span class="font-mono">{{ $employee->employee_code }}</span></p>
            </div>
            <a href="{{ route('admin.reports.index', ['month' => $month->format('Y-m')]) }}" class="btn-secondary">Kembali ke Rekap</a>
        </div>
    </x-slot>

    @php
        $tones = [
            'emerald' => 'bg-emerald-50 text-emerald-700',
            'amber' => 'bg-amber-50 text-amber-700',
            'sky' => 'bg-sky-50 text-sky-700',
            'violet' => 'bg-violet-50 text-violet-700',
            'rose' => 'bg-rose-50 text-rose-700',
            'slate' => 'bg-slate-100 text-slate-500',
            'indigo' => 'bg-indigo-50 text-indigo-700',
        ];
    @endphp

    <div>
        <div class="space-y-4">
            @include('admin.partials.flash')
            {{-- Pilih bulan --}}
            <div class="card flex items-center justify-between p-3">
                <a href="{{ route('admin.reports.detail', array_filter(['employee' => $employee, 'month' => $prevMonth, 'filter' => ($filter ?? 'semua') !== 'semua' ? $filter : null])) }}" class="btn-secondary !px-3 !py-2">‹ Sebelumnya</a>
                <form method="GET" action="{{ route('admin.reports.detail', $employee) }}" class="flex items-center gap-2">
                    <input type="hidden" name="month">
                    @if (($filter ?? 'semua') !== 'semua')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    <select name="mo" class="input !w-auto !py-1.5" aria-label="Bulan"
                        onchange="this.form.month.value = this.form.yr.value + '-' + this.form.mo.value; this.form.submit();">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ sprintf('%02d', $m) }}" @selected($month->month === $m)>{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                    <select name="yr" class="input !w-auto !py-1.5" aria-label="Tahun"
                        onchange="this.form.month.value = this.form.yr.value + '-' + this.form.mo.value; this.form.submit();">
                        @foreach (range(min(now()->year - 2, $month->year), max(now()->year + 1, $month->year)) as $y)
                            <option value="{{ $y }}" @selected($month->year === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('admin.reports.detail', array_filter(['employee' => $employee, 'month' => $nextMonth, 'filter' => ($filter ?? 'semua') !== 'semua' ? $filter : null])) }}" class="btn-secondary !px-3 !py-2">Berikutnya ›</a>
            </div>
            <p class="text-center text-xs text-slate-500">Periode {{ $periodStart->translatedFormat('d M Y') }} – {{ $periodEnd->translatedFormat('d M Y') }}</p>

            {{-- Ringkasan --}}
            <section class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                @foreach ([
                    'hadir_kerja' => ['Masuk hari kerja', 'text-emerald-600'],
                    'hadir_libur' => ['Masuk hari libur', 'text-indigo-600'],
                    'dinas' => ['Luar kota', 'text-sky-600'],
                    'izin' => ['Izin & Cuti & Sakit', 'text-violet-600'],
                    'cuti' => ['Cuti', 'text-purple-600'],
                    'sakit' => ['Sakit', 'text-red-600'],
                    'terlambat' => ['Jumlah telat', 'text-amber-600'],
                    'tepat' => ['Tepat waktu', 'text-teal-600'],
                    'tanpa' => ['Tidak hadir', 'text-rose-600'],
                    'tidak_pulang' => ['Tidak pulang', 'text-orange-600'],
                    'libur' => ['Hari libur', 'text-slate-500'],
                    'payroll' => ['Hitungan payroll (×)', 'text-slate-900'],
                    'lembur_jam' => ['Total jam lembur', 'text-slate-900'],
                ] as $key => [$label, $color])
                    @php $isActiveFilter = ($filter ?? 'semua') === $key; @endphp
                    <a href="{{ route('admin.reports.detail', array_filter(['employee' => $employee, 'month' => $month->format('Y-m'), 'filter' => $isActiveFilter ? null : $key])) }}"
                       title="{{ $isActiveFilter ? 'Klik untuk menampilkan semua hari' : 'Klik untuk hanya menampilkan hari: '.$label }}"
                       class="card p-4 text-center transition hover:-translate-y-0.5 hover:shadow-md {{ $isActiveFilter ? 'ring-2 ring-indigo-500 bg-indigo-50/60' : '' }}">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums {{ $color }}">{{ $key === 'lembur_jam' ? rtrim(rtrim(number_format($summary[$key], 2), '0'), '.') ?: '0' : $summary[$key] }}</p>
                    </a>
                @endforeach
            </section>
            @if (($filter ?? 'semua') !== 'semua')
                <p class="text-center text-xs text-slate-500">
                    Menampilkan hari terfilter saja.
                    <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('admin.reports.detail', ['employee' => $employee, 'month' => $month->format('Y-m')]) }}">Tampilkan semua hari</a>
                </p>
            @endif

            {{-- Detail per hari --}}
            <section class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kehadiran</th>
                            <th>Ketepatan</th>
                            <th>Jam masuk</th>
                            <th>Jam pulang</th>
                            <th class="text-right">Durasi (jam)</th>
                            <th class="text-right">Payroll</th>
                            <th>Lembur</th>
                            <th>Jadwal</th>
                            @can('attendance.logs.edit')
                                <th>Aksi</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($days as $day)
                            @php $missingCheckout = ! empty($day['in']) && empty($day['out']) && ! $day['date']->isToday(); @endphp
                            <tr>
                                <td class="whitespace-nowrap">{{ $day['date']->translatedFormat('D, d M Y') }}</td>
                                <td>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $missingCheckout ? $tones['amber'] : ($tones[$day['tone']] ?? $tones['slate']) }}" @if ($missingCheckout) title="Tidak pulang: jam pulang belum tercatat" @endif>{{ $day['kehadiran'] }}</span>
                                    @if (! empty($day['destination']))<span class="block text-xs text-slate-500">{{ $day['destination'] }}</span>@endif
                                </td>
                                <td class="whitespace-nowrap text-xs {{ $day['ketepatan'] === 'Terlambat' ? 'font-semibold text-amber-600' : 'text-slate-600' }}">{{ $day['ketepatan'] ?? '–' }}</td>
                                <td class="tabular-nums">{{ $day['in'] ?? '–' }}</td>
                                <td class="tabular-nums {{ $missingCheckout ? 'font-semibold text-amber-700' : '' }}">{{ $day['out'] ?? '–' }}</td>
                                <td class="text-right tabular-nums {{ $missingCheckout ? 'text-amber-700' : '' }}">{{ $day['duration'] !== null ? number_format($day['duration'], 2) : '–' }}</td>
                                <td class="text-right font-semibold tabular-nums">{{ $day['payroll'] ? $day['payroll'].'×' : '–' }}</td>
                                <td class="whitespace-nowrap text-xs">
                                    @if ($day['ot_hours'] > 0)
                                        <span class="font-semibold text-slate-900">{{ $day['ot_in'] }}–{{ $day['ot_out'] }}</span>
                                        <span class="text-slate-500">({{ rtrim(rtrim(number_format($day['ot_hours'], 2), '0'), '.') }} jam)</span>
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $day['hours'] ?? '–' }}</td>
                                @can('attendance.logs.edit')
                                    <td class="whitespace-nowrap">
                                        @if (! empty($day['attendance_id']))
                                            <a class="link font-medium" href="{{ route('admin.reports.attendance.edit', array_filter(['employee' => $employee, 'attendance' => $day['attendance_id'], 'month' => $month->format('Y-m'), 'filter' => ($filter ?? 'semua') !== 'semua' ? $filter : null])) }}">Edit</a>
                                        @elseif (! $day['date']->isFuture())
                                            <a class="inline-block rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100" title="Tambahkan absen manual untuk hari ini" href="{{ route('admin.reports.attendance.create', ['employee' => $employee, 'date' => $day['date']->toDateString(), 'month' => $month->format('Y-m')]) }}">Tambah</a>
                                        @else
                                            <span class="text-slate-400">–</span>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('attendance.logs.edit') ? 10 : 9 }}" class="py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
