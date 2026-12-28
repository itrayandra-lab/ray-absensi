<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Riwayat Absensi</h2>
            <p class="text-sm text-slate-500">Rekap absensi {{ $employee->name }}</p>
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
        $params = fn (array $extra = []) => array_merge(['month' => $month->format('Y-m'), 'filter' => $filter], $extra);
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        {{-- Pilih bulan --}}
        <div class="card flex items-center justify-between p-3">
            <a href="{{ route('riwayat.index', ['month' => $prevMonth, 'filter' => $filter]) }}" class="btn-secondary !px-3 !py-2">‹ Sebelumnya</a>
            <span class="font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</span>
            @if ($isCurrentMonth)
                <span class="w-28 text-right text-sm text-slate-400">Bulan ini</span>
            @else
                <a href="{{ route('riwayat.index', ['month' => $nextMonth, 'filter' => $filter]) }}" class="btn-secondary !px-3 !py-2">Berikutnya ›</a>
            @endif
        </div>

        {{-- Ringkasan --}}
        <section class="card grid grid-cols-4 gap-x-2 gap-y-5 p-4 text-center">
            @foreach ([
                'hadir' => ['Hadir', 'text-emerald-600'],
                'tepat' => ['Tepat waktu', 'text-emerald-600'],
                'terlambat' => ['Terlambat', 'text-amber-600'],
                'dinas' => ['Dinas', 'text-sky-600'],
                'izin' => ['Izin & Cuti & Sakit', 'text-violet-600'],
                'cuti' => ['Cuti', 'text-purple-600'],
                'sakit' => ['Sakit', 'text-red-600'],
                'tanpa' => ['Tidak Hadir', 'text-rose-600'],
                'libur' => ['Hari libur', 'text-slate-700'],
                'tidak_masuk' => ['Tidak absen masuk', 'text-indigo-600'],
                'tidak_pulang' => ['Tidak absen pulang', 'text-indigo-600'],
                'lembur_jam' => ['Total jam lembur', 'text-slate-900'],
            ] as $key => [$label, $color])
                @php $isActiveFilter = $filter === $key; @endphp
                <a href="{{ route('riwayat.index', $params(['filter' => $isActiveFilter ? 'semua' : $key])) }}"
                   title="{{ $isActiveFilter ? 'Klik untuk menampilkan semua hari' : 'Klik untuk hanya menampilkan: '.$label }}"
                   class="min-w-0 rounded-xl p-1 transition hover:bg-slate-50 {{ $isActiveFilter ? 'bg-indigo-50 ring-2 ring-indigo-500' : '' }}">
                    <p class="text-xs font-medium leading-snug text-slate-600 sm:text-sm">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums sm:text-2xl {{ $color }}">{{ $key === 'lembur_jam' ? (rtrim(rtrim(number_format($summary[$key], 2), '0'), '.') ?: '0') : $summary[$key] }}</p>
                </a>
            @endforeach
        </section>

        {{-- Filter --}}
        <div class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-200/70 p-1">
            @foreach ($filters as $key => $label)
                <a href="{{ route('riwayat.index', $params(['filter' => $key])) }}"
                    class="rounded-xl px-2 py-2.5 text-center text-sm font-semibold transition {{ $filter === $key ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Periode dalam kalimat biasa; link reset filter bila kartu ringkasan sedang aktif --}}
        <p class="text-center text-sm text-slate-600">
            Periode absen <span class="font-semibold text-slate-800">{{ $periodStart->translatedFormat('j M') }} – {{ $periodEnd->translatedFormat('j M Y') }}</span>
            @if ($filter !== 'semua')
                · <a href="{{ route('riwayat.index', $params(['filter' => 'semua'])) }}" class="link font-semibold text-indigo-600 hover:underline" title="Reset filter, tampilkan semua hari">Tampilkan semua</a>
            @endif
        </p>

        {{-- Legenda status (FR-E8): arti setiap label di daftar --}}
        <details class="card p-4 text-sm text-slate-600">
            <summary class="cursor-pointer font-semibold text-slate-800">Arti status</summary>
            <dl class="mt-3 grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
                <div><dt class="font-semibold text-emerald-700 inline">Tepat waktu</dt> — masuk sebelum jam masuk + toleransi.</div>
                <div><dt class="font-semibold text-amber-700 inline">Terlambat</dt> — masuk setelah jam masuk + toleransi.</div>
                <div><dt class="font-semibold text-sky-700 inline">Dinas</dt> — dinas luar kota yang disetujui; absen tidak dibatasi radius.</div>
                <div><dt class="font-semibold text-slate-700 inline">Lembur</dt> — jam lembur dari pengajuan yang disetujui. Baris Dinas/Izin/Cuti/Sakit/Lembur bisa diklik untuk melihat detail pengajuannya.</div>
                <div><dt class="font-semibold text-violet-700 inline">Izin, Cuti & Sakit</dt> — pengajuan yang disetujui; tetap tampil walau Anda absen di hari itu.</div>
                <div><dt class="font-semibold text-slate-700 inline">Libur</dt> — hari libur atau bukan hari kerja sesuai jam kerja.</div>
                <div><dt class="font-semibold text-rose-700 inline">Tidak Hadir</dt> — hari kerja tanpa jam masuk dan jam pulang, dan tanpa pengajuan.</div>
                <div><dt class="font-semibold text-amber-700 inline">Belum absen</dt> — hari ini, belum ada absen.</div>
                <div><dt class="font-semibold text-indigo-700 inline">Buat Pengajuan</dt> — absen hari itu belum lengkap dan belum diajukan; tombolnya membuka form pengajuan.</div>
                <div><dt class="font-semibold text-amber-700 inline">Menunggu persetujuan</dt> — pengajuan koreksi hari itu sudah dikirim.</div>
            </dl>
        </details>

        {{-- Daftar per hari --}}
        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full table-fixed text-left text-base">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:text-sm">
                        <tr>
                            <th scope="col" class="w-16 px-3 py-3 text-center">Tanggal</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($days as $day)
                            @php
                                // Baris dengan pengajuan (dinas > izin/cuti/sakit > lembur) bisa diklik ke detail pengajuannya.
                                $subType = ! empty($day['trip_id']) ? 'trip' : (! empty($day['leave_id']) ? 'leave' : (! empty($day['overtime_id']) ? 'overtime' : null));
                                $subUrl = $subType ? route('pengajuan.submission.show', ['type' => $subType, 'id' => $day[$subType.'_id'], 'month' => $month->format('Y-m')]) : null;
                                $subTitle = $subType ? 'Lihat pengajuan '.(['trip' => 'dinas', 'leave' => strtolower(\App\Models\LeaveRequest::TYPES[$day['leave_type']] ?? 'izin'), 'overtime' => 'lembur'][$subType]) : null;
                            @endphp
                            <tr class="align-middle {{ $day['tone'] === 'slate' ? 'opacity-70' : '' }}">
                                <td class="px-3 py-4 text-center">
                                    <p class="text-2xl font-bold leading-none text-slate-900">@if ($subUrl)<a href="{{ $subUrl }}" title="{{ $subTitle }}" class="hover:text-indigo-700 hover:underline">{{ $day['date']->format('d') }}</a>@else{{ $day['date']->format('d') }}@endif</p>
                                    <p class="mt-1 text-sm uppercase text-slate-500">{{ $day['date']->translatedFormat('D') }}</p>
                                </td>

                                <td class="px-3 py-4">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-2">
                                        @if ($subUrl)
                                            <a href="{{ $subUrl }}" title="{{ $subTitle }}"><span class="whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold {{ $tones[$day['tone']] }} hover:underline">{{ $day['kehadiran'] }}</span></a>
                                        @else
                                            <span class="whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold {{ $tones[$day['tone']] }}">{{ $day['kehadiran'] }}</span>
                                        @endif
                                        @if (! empty($day['destination']))<span class="text-sm text-slate-500">{{ $day['destination'] }}</span>@endif
                                        @if ($day['ketepatan'])
                                            <span class="text-sm {{ $day['ketepatan'] === 'Terlambat' ? 'font-semibold text-amber-600' : 'text-slate-600' }}">{{ $day['ketepatan'] }}</span>
                                        @endif
                                        @if ($day['correction'] === 'pending')
                                            <a href="{{ route('pengajuan.index') }}" class="ml-auto inline-flex items-center rounded-lg bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-700">Menunggu persetujuan</a>
                                        @elseif ($day['fixType'])
                                            <a href="{{ route('pengajuan.index', ['jenis' => 'koreksi', 'tanggal' => $day['date']->toDateString(), 'tipe' => $day['fixType']]) }}"
                                                class="ml-auto inline-flex items-center rounded-lg border border-indigo-200 px-3 py-1.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Buat Pengajuan</a>
                                        @endif
                                    </div>
                                    @if ($day['correction'] === 'rejected' && $day['fixType'])
                                        <p class="mt-1.5 text-sm text-rose-600">Pengajuan sebelumnya ditolak, bisa diajukan lagi</p>
                                    @endif
                                    @if ($day['pending'])
                                        <p class="mt-1.5 text-sm text-amber-600">Menunggu persetujuan</p>
                                    @endif
                                    @if (! $day['hasPunch'] && $day['noPunch'] && $day['correction'] === 'pending')
                                        <p class="mt-1.5 text-sm text-slate-500">Koreksi sudah diajukan</p>
                                    @elseif (! $day['hasPunch'] && $day['noPunch'])
                                        <p class="mt-1.5 text-sm font-medium text-rose-600">Belum ada absen masuk dan pulang</p>
                                    @elseif (! $day['hasPunch'] && $day['hours'])
                                        <p class="mt-1.5 text-sm text-slate-500">Jadwal {{ $day['hours'] }}</p>
                                    @endif
                                    @if ($day['hasPunch'])
                                        <dl class="mt-3 grid max-w-xs grid-cols-2 gap-2">
                                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                                <dt class="text-sm text-slate-500">Masuk</dt>
                                                <dd class="font-mono text-lg font-semibold text-slate-900">{{ $day['in'] ?? '–' }}</dd>
                                            </div>
                                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                                <dt class="text-sm text-slate-500">Pulang</dt>
                                                <dd class="font-mono text-lg font-semibold text-slate-900">{{ $day['out'] ?? '–' }}</dd>
                                            </div>
                                        </dl>
                                    @endif
                                    @if (($day['ot_hours'] ?? 0) > 0)
                                        @php $otChip = 'mt-2 inline-flex flex-wrap items-center gap-x-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs text-amber-900'; @endphp
                                        @if (! empty($day['overtime_id']))
                                            <a href="{{ route('pengajuan.submission.show', ['type' => 'overtime', 'id' => $day['overtime_id'], 'month' => $month->format('Y-m')]) }}" title="Lihat pengajuan lembur" class="{{ $otChip }} hover:bg-amber-100">
                                        @else
                                            <span class="{{ $otChip }}">
                                        @endif
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-3.5 w-3.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                            <span class="font-semibold uppercase tracking-wide">Lembur</span>
                                            <span class="tabular-nums">{{ $day['ot_in'] }}–{{ $day['ot_out'] }} ({{ rtrim(rtrim(number_format($day['ot_hours'], 2), '0'), '.') }} jam)</span>
                                            @if (! empty($day['spl_number']))<span class="text-amber-300">|</span><span>Nomor SPL: <span class="font-semibold">{{ $day['spl_number'] }}</span></span>@endif
                                        @if (! empty($day['overtime_id']))
                                            </a>
                                        @else
                                            </span>
                                        @endif
                                    @endif
                                </td>                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="p-6 text-center text-sm text-slate-500">
                                    @if ($filter === 'tanpa')
                                        Tidak ada hari Tidak Hadir di periode ini.
                                    @elseif ($filter === 'lembur_jam')
                                        Tidak ada hari lembur di periode ini.
                                    @elseif (in_array($filter, ['dinas', 'cuti', 'sakit', 'izin']))
                                        Tidak ada hari {{ $filter === 'dinas' ? 'dinas' : $filter }} di periode ini.
                                    @else
                                        Belum ada riwayat absensi. Riwayat absensi Anda akan muncul setelah melakukan absen masuk.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
