<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Kalender</h2>
            <p class="text-sm text-slate-500">Kehadiran dan ulang tahun per hari</p>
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
        $dots = [
            'emerald' => 'bg-emerald-500',
            'amber' => 'bg-amber-500',
            'sky' => 'bg-sky-500',
            'violet' => 'bg-violet-500',
            'rose' => 'bg-rose-500',
            'slate' => 'bg-slate-400',
        ];
        $legend = [
            ['emerald', 'Hadir'],
            ['amber', 'Terlambat'],
            ['sky', 'Dinas'],
            ['violet', 'Izin & Cuti'],
            ['rose', 'Tidak Hadir'],
            ['slate', 'Libur'],
        ];
        $rosterGroups = [
            'hadir' => ['Hadir', 'text-emerald-700 bg-emerald-50'],
            'terlambat' => ['Terlambat', 'text-amber-700 bg-amber-50'],
            'izin' => ['Izin & Cuti', 'text-violet-700 bg-violet-50'],
            'dinas' => ['Dinas', 'text-sky-700 bg-sky-50'],
            'tidak_hadir' => ['Tidak Hadir', 'text-rose-700 bg-rose-50'],
        ];
    @endphp

    <div class="mx-auto max-w-2xl space-y-4">
        {{-- Pilih bulan --}}
        <div class="card flex items-center justify-between p-3">
            <a href="{{ route('kalender.index', ['month' => $prevMonth]) }}" class="btn-secondary !px-3 !py-2">‹ Sebelumnya</a>
            <span class="font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</span>
            @if ($isCurrentMonth)
                <a href="{{ route('kalender.index') }}" class="text-sm font-semibold text-indigo-600">Hari ini</a>
            @else
                <a href="{{ route('kalender.index', ['month' => $nextMonth]) }}" class="btn-secondary !px-3 !py-2">Berikutnya ›</a>
            @endif
        </div>

        {{-- Grid bulan --}}
        <section class="card p-3 sm:p-4">
            <div class="grid text-center text-xs font-medium text-slate-500" style="grid-template-columns: repeat(7, minmax(0, 1fr));">
                @foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $w)
                    <div class="py-2">{{ $w }}</div>
                @endforeach
            </div>
            <div class="grid gap-y-1 text-center" style="grid-template-columns: repeat(7, minmax(0, 1fr));">
                @for ($i = 0; $i < $month->dayOfWeek; $i++)
                    <div></div>
                @endfor
                @for ($d = 1; $d <= $month->daysInMonth; $d++)
                    @php
                        $date = $month->copy()->day($d);
                        $tone = $days->get($date->toDateString())['tone'] ?? null;
                        $isToday = $date->isToday();
                        $isSelected = $selectedDate && $selectedDate->isSameDay($date);
                    @endphp
                    <a href="{{ route('kalender.index', ['month' => $month->format('Y-m'), 'date' => $date->toDateString()]) }}"
                        class="relative mx-auto flex h-10 w-10 items-center justify-center rounded-xl text-sm font-semibold transition sm:h-11 sm:w-11
                            {{ $isToday ? 'bg-indigo-600 text-white' : 'text-slate-800 hover:bg-slate-100' }}
                            {{ $isSelected && ! $isToday ? 'ring-2 ring-indigo-500' : '' }}">
                        {{ $d }}
                        @if ($tone)
                            <span class="absolute bottom-1 h-1.5 w-1.5 rounded-full {{ $isToday ? 'bg-white' : ($dots[$tone] ?? 'bg-slate-400') }}"></span>
                        @endif
                    </a>
                @endfor
            </div>

            {{-- Legenda --}}
            <div class="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs text-slate-600">
                @foreach ($legend as [$tone, $label])
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $dots[$tone] }}"></span>{{ $label }}</span>
                @endforeach
            </div>
        </section>

        {{-- Tanggal yang dipilih --}}
        @if ($selectedDate)
            <h3 class="px-1 text-sm font-semibold uppercase tracking-wider text-slate-400">
                {{ $selectedDate->isToday() ? 'Hari ini' : $selectedDate->translatedFormat('l, j F Y') }}
            </h3>

            @php
                $initials = fn (string $n) => collect(explode(' ', trim($n)))->filter()->take(2)
                    ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                $badges = [
                    'ulang_tahun' => ['Ulang tahun', 'bg-pink-50 text-pink-700'],
                    'hadir' => ['Hadir', 'bg-emerald-50 text-emerald-700'],
                    'terlambat' => ['Terlambat', 'bg-amber-50 text-amber-700'],
                    'dinas' => ['Dinas', 'bg-sky-50 text-sky-700'],
                    'izin' => ['Izin & Cuti', 'bg-violet-50 text-violet-700'],
                    'tidak_hadir' => ['Tidak Hadir', 'bg-rose-50 text-rose-700'],
                ];
            @endphp

            {{-- Ulang tahun --}}
            @include('kalender.partials.accordion', [
                'title' => 'Ulang Tahun',
                'count' => $birthdays->count(),
                'people' => $birthdays,
                'empty' => 'Tidak ada karyawan yang ulang tahun.',
            ])

            {{-- Siapa saja yang hadir (hanya untuk yang punya izin Log Absensi) --}}
            @if ($roster)
                @if ($roster['libur'])
                    <p class="px-1 text-sm text-slate-500">Hari ini hari libur.</p>
                @endif

                @include('kalender.partials.accordion', [
                    'title' => 'Hadir',
                    'count' => count($roster['hadir']),
                    'people' => $roster['hadir'],
                    'empty' => 'Belum ada yang hadir.',
                ])

                @include('kalender.partials.accordion', [
                    'title' => 'Tidak Hadir',
                    'count' => count($roster['tidak_hadir']),
                    'people' => $roster['tidak_hadir'],
                    'empty' => 'Tidak ada yang tidak hadir.',
                ])
            @endif

            {{-- Status pribadi --}}
            @if ($selected)
                <section class="card p-4">
                    <p class="text-sm font-semibold text-slate-500">Kehadiran Anda</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold {{ $tones[$selected['tone']] ?? $tones['slate'] }}">{{ $selected['kehadiran'] }}</span>
                        @if ($selected['ketepatan'])
                            <span class="text-sm {{ $selected['ketepatan'] === 'Terlambat' ? 'font-semibold text-amber-600' : 'text-slate-600' }}">{{ $selected['ketepatan'] }}</span>
                        @endif
                        @if ($selected['pending'])
                            <span class="text-sm text-amber-600">Menunggu persetujuan</span>
                        @endif
                    </div>

                    @if ($selected['hasPunch'])
                        <dl class="mt-3 grid max-w-xs grid-cols-2 gap-2">
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <dt class="text-xs font-medium text-slate-500">Jam masuk</dt>
                                <dd class="font-mono text-lg font-semibold text-slate-900">{{ $selected['in'] ?? '–' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <dt class="text-xs font-medium text-slate-500">Jam pulang</dt>
                                <dd class="font-mono text-lg font-semibold text-slate-900">{{ $selected['out'] ?? '–' }}</dd>
                            </div>
                        </dl>
                    @elseif ($selected['noPunch'])
                        <p class="mt-3 text-sm font-medium text-rose-600">Tidak ada jam masuk dan jam pulang.</p>
                    @elseif ($selected['hours'])
                        <p class="mt-3 text-sm text-slate-500">Jadwal {{ $selected['hours'] }}</p>
                    @endif

                    @if ($selected['fixType'])
                        <a href="{{ route('pengajuan.index', ['jenis' => 'koreksi', 'tanggal' => $selectedDate->toDateString(), 'tipe' => $selected['fixType']]) }}"
                            class="mt-3 inline-flex rounded-lg border border-indigo-200 px-3 py-1.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Buat Pengajuan</a>
                    @endif
                </section>
            @endif
        @endif

        {{-- Ringkasan pribadi bulan ini --}}
        @if ($summary)
            <section class="card grid grid-cols-2 gap-4 p-4 text-center sm:grid-cols-5">
                @foreach ([
                    'hadir' => ['Hadir', 'text-emerald-600'],
                    'terlambat' => ['Terlambat', 'text-amber-600'],
                    'dinas' => ['Dinas', 'text-sky-600'],
                    'izin' => ['Izin & Cuti', 'text-violet-600'],
                    'tanpa' => ['Tidak Hadir', 'text-rose-600'],
                ] as $key => [$label, $color])
                    <div class="min-w-0">
                        <p class="text-sm font-medium leading-snug text-slate-600">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums {{ $color }}">{{ $summary[$key] }}</p>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</x-app-layout>
