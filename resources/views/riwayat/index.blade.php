<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Attendance</h2>
                <p class="text-sm text-slate-500">Rekap absensi {{ $employee->name }}</p>
            </div>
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
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        {{-- Pilih bulan --}}
        <div class="card flex items-center justify-between p-3">
            <a href="{{ route('riwayat.index', ['month' => $prevMonth]) }}" class="btn-secondary !px-3 !py-2">‹ Sebelumnya</a>
            <span class="font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</span>
            @if ($isCurrentMonth)
                <span class="w-28 text-right text-xs text-slate-400">Bulan ini</span>
            @else
                <a href="{{ route('riwayat.index', ['month' => $nextMonth]) }}" class="btn-secondary !px-3 !py-2">Berikutnya ›</a>
            @endif
        </div>

        {{-- Ringkasan --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'hadir' => ['Hadir', 'text-emerald-600'],
                'terlambat' => ['Terlambat', 'text-amber-600'],
                'dinas' => ['Dinas', 'text-sky-600'],
                'izin' => ['Izin/Cuti', 'text-violet-600'],
                'alpha' => ['Alpha', 'text-rose-600'],
            ] as $key => [$label, $color])
                <div class="card p-4 text-center">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums {{ $color }}">{{ $summary[$key] }}</p>
                </div>
            @endforeach
        </section>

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
                                <span class="text-xs text-amber-600">Menunggu review</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($day['in'] || $day['out'])
                                Masuk <span class="font-mono font-medium text-slate-700">{{ $day['in'] ?? '--:--' }}</span>
                                · Pulang <span class="font-mono font-medium text-slate-700">{{ $day['out'] ?? '--:--' }}</span>
                            @elseif ($day['hours'])
                                Jadwal {{ $day['hours'] }}
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">Belum ada data untuk bulan ini.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
