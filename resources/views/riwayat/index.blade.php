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
        ];
        $params = fn (array $extra = []) => array_merge(['month' => $month->format('Y-m'), 'filter' => $filter], $extra);
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        {{-- Pilih bulan --}}
        <div class="card flex items-center justify-between p-3">
            <a href="{{ route('riwayat.index', ['month' => $prevMonth, 'filter' => $filter]) }}" class="btn-secondary !px-3 !py-2">‹ Sebelumnya</a>
            <span class="font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</span>
            @if ($isCurrentMonth)
                <span class="w-28 text-right text-xs text-slate-400">Bulan ini</span>
            @else
                <a href="{{ route('riwayat.index', ['month' => $nextMonth, 'filter' => $filter]) }}" class="btn-secondary !px-3 !py-2">Berikutnya ›</a>
            @endif
        </div>

        {{-- Ringkasan --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'hadir' => ['Hadir', 'text-emerald-600'],
                'terlambat' => ['Terlambat', 'text-amber-600'],
                'dinas' => ['Dinas', 'text-sky-600'],
                'izin' => ['Izin & Cuti', 'text-violet-600'],
                'tanpa' => ['Alpa', 'text-rose-600'],
            ] as $key => [$label, $color])
                <div class="card p-4 text-center">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums {{ $color }}">{{ $summary[$key] }}</p>
                </div>
            @endforeach
        </section>

        {{-- Filter --}}
        <div class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-200/70 p-1">
            @foreach ($filters as $key => $label)
                <a href="{{ route('riwayat.index', $params(['filter' => $key])) }}"
                    class="rounded-xl px-2 py-2 text-center text-xs font-semibold transition sm:text-sm {{ $filter === $key ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Legenda status (FR-E8): arti setiap label di daftar --}}
        <details class="card p-4 text-sm text-slate-600">
            <summary class="cursor-pointer font-semibold text-slate-800">Arti status</summary>
            <dl class="mt-3 grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2">
                <div><dt class="font-semibold text-emerald-700 inline">Tepat waktu</dt> — masuk sebelum jam masuk + toleransi.</div>
                <div><dt class="font-semibold text-amber-700 inline">Terlambat</dt> — masuk setelah jam masuk + toleransi.</div>
                <div><dt class="font-semibold text-sky-700 inline">Dinas</dt> — dinas luar kota yang disetujui; absen tidak dibatasi radius.</div>
                <div><dt class="font-semibold text-violet-700 inline">Izin & Cuti</dt> — pengajuan yang disetujui.</div>
                <div><dt class="font-semibold text-slate-700 inline">Libur</dt> — hari libur atau bukan hari kerja sesuai jam kerja.</div>
                <div><dt class="font-semibold text-rose-700 inline">Alpa</dt> — hari kerja lewat tanpa absen dan tanpa pengajuan.</div>
                <div><dt class="font-semibold text-amber-700 inline">Belum absen</dt> — hari ini, belum ada absen.</div>
                <div><dt class="font-semibold text-indigo-700 inline">Buat pengajuan absen</dt> — absen hari itu belum lengkap; tombolnya membuka form pengajuan.</div>
            </dl>
        </details>

        {{-- Daftar per hari --}}
        <section class="card divide-y divide-slate-100 overflow-hidden">
            @forelse ($days as $day)
                <div class="flex items-center gap-4 p-4 {{ $day['tone'] === 'slate' ? 'opacity-70' : '' }}">
                    <div class="w-12 shrink-0 text-center">
                        <p class="text-lg font-bold leading-none text-slate-900">{{ $day['date']->format('d') }}</p>
                        <p class="mt-1 text-[11px] uppercase text-slate-500">{{ $day['date']->translatedFormat('D') }}</p>
                    </div>

                    <div class="min-w-0 flex-1 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tones[$day['tone']] }}">{{ $day['label'] }}</span>
                            @if ($day['pending'])
                                <span class="text-xs text-amber-600">Menunggu persetujuan</span>
                            @endif
                            @if ($day['fixType'])
                                <a href="{{ route('pengajuan.index', ['jenis' => 'koreksi', 'tanggal' => $day['date']->toDateString(), 'tipe' => $day['fixType']]) }}"
                                    class="rounded-lg border border-indigo-200 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Buat pengajuan absen</a>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($day['hasPunch'])
                                Masuk <span class="font-mono font-medium text-slate-700">{{ $day['in'] ?? '--:--' }}</span>
                                · Pulang <span class="font-mono font-medium text-slate-700">{{ $day['out'] ?? '--:--' }}</span>
                            @elseif ($day['hours'])
                                Jadwal {{ $day['hours'] }}
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">
                    @if ($filter === 'tanpa')
                        Tidak ada hari Alpa di bulan ini.
                    @else
                        Belum ada riwayat absensi. Riwayat absensi Anda akan muncul setelah melakukan Work On.
                    @endif
                </p>
            @endforelse
        </section>
    </div>
</x-app-layout>
