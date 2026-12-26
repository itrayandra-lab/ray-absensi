@php
    $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $firstOffset = $start->dayOfWeekIso - 1;
    $sel = \Illuminate\Support\Carbon::parse($selected);
    $badge = match (true) {
        $log !== null => ['Sudah diisi', 'bg-emerald-100 text-emerald-700'],
        $marker === 'leave' => [$day['kehadiran'] ?? 'Cuti/Sakit', 'bg-amber-100 text-amber-700'],
        $marker === 'off' => ['Libur', 'bg-slate-200 text-slate-600'],
        default => ['Belum diisi', 'bg-slate-100 text-slate-600'],
    };
    $periodUrl = fn ($p) => route('workspace.worklog', ['period' => $p]);
@endphp
<x-app-layout>
    <x-slot name="header">@include('workspace._header', ['title' => 'Jurnal Kerja'])</x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        @include('admin.partials.flash')

        {{-- Kalender periode absen --}}
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3">
                <a href="{{ $periodUrl($prev) }}" class="grid h-9 w-9 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Periode sebelumnya">&lsaquo;</a>
                <div class="text-center">
                    <p class="font-semibold text-slate-900">{{ $label->translatedFormat('F Y') }}</p>
                    <p class="text-xs text-slate-500">{{ $start->translatedFormat('d M') }} – {{ $end->translatedFormat('d M Y') }}</p>
                </div>
                @if ($next)
                    <a href="{{ $periodUrl($next) }}" class="grid h-9 w-9 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Periode berikutnya">&rsaquo;</a>
                @else
                    <span class="grid h-9 w-9 place-items-center text-slate-300" aria-hidden="true">&rsaquo;</span>
                @endif
            </div>
            <div class="grid grid-cols-7 border-t border-slate-100 bg-slate-50 text-center text-xs font-semibold text-slate-500">
                @foreach ($dayNames as $name)<div class="py-2">{{ $name }}</div>@endforeach
            </div>
            <div class="grid grid-cols-7 text-center">
                @for ($i = 0; $i < $firstOffset; $i++)<div class="border-t border-slate-100 bg-slate-50/50"></div>@endfor
                @foreach ($cells as $key => $cell)
                    @php
                        $m = $cell['marker'];
                        $isSel = $key === $selected;
                        $tone = $m === 'off' ? 'bg-slate-100' : '';
                    @endphp
                    @if ($m === null)
                        {{-- Belum waktunya: tidak aktif dan tidak bisa diisi --}}
                        <div class="border-t border-slate-100 py-2 text-slate-300" data-marker="future" aria-disabled="true">
                            <span class="block text-sm">{{ $cell['date']->day }}</span><span class="block h-4"></span>
                        </div>
                    @else
                        <a href="{{ route('workspace.worklog', ['period' => $label->format('Y-m'), 'date' => $key]) }}" data-marker="{{ $m }}"
                            class="block border-t border-slate-100 py-2 {{ $tone }} {{ $isSel ? 'bg-indigo-50 ring-2 ring-inset ring-indigo-300' : 'hover:bg-slate-50' }}">
                            <span class="mx-auto grid h-6 w-6 place-items-center rounded-full text-sm {{ $cell['date']->isSameDay($today) ? 'border-2 border-indigo-600 font-bold text-slate-900' : ($m === 'off' ? 'text-slate-400' : 'text-slate-800') }}">{{ $cell['date']->day }}</span>
                            <span class="mt-1 flex h-4 items-center justify-center">
                                @if ($m === 'done')
                                    <svg class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-label="Sudah diisi"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                                @elseif ($m === 'off')
                                    <span class="h-2.5 w-2.5 rounded-sm bg-slate-800" aria-label="Libur"></span>
                                @elseif ($m === 'leave')
                                    <svg class="h-4 w-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-label="Cuti atau sakit"><path d="M10 3l8 14H2L10 3z"/></svg>
                                @else
                                    <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-300" aria-label="Belum diisi"></span>
                                @endif
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
                <span class="flex items-center gap-1"><svg class="h-3.5 w-3.5 text-emerald-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg> Sudah diisi</span>
                <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-slate-800"></span> Libur</span>
                <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full border-2 border-slate-300"></span> Belum diisi</span>
                <span class="flex items-center gap-1"><svg class="h-3.5 w-3.5 text-amber-400" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3l8 14H2L10 3z"/></svg> Cuti/sakit</span>
            </div>
        </section>

        {{-- Jurnal tanggal terpilih --}}
        <section class="card" x-data="{ edit: {{ $log ? 'false' : 'true' }} }">
            <div class="flex items-start justify-between gap-3 p-5">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ $sel->translatedFormat('d F Y') }}</h3>
                    @if ($log)<p class="mt-0.5 text-xs text-slate-500">Disimpan {{ $log->updated_at->format('H.i') }} WIB</p>@endif
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
            </div>

            @if ($day)
                <div class="border-t border-slate-100 px-5 py-3 text-sm">
                    <p class="text-xs font-semibold text-slate-500">Kehadiran</p>
                    <p class="text-slate-900">{{ $day['kehadiran'] }}@if ($day['in']) · {{ $day['in'] }}{{ $day['out'] ? ' – '.$day['out'] : '' }}@endif</p>
                </div>
            @endif

            @if ($log)
                <div x-show="!edit">
                    @foreach (['activity' => 'Aktivitas', 'result' => 'Hasil', 'issue' => 'Kendala', 'notes' => 'Catatan'] as $field => $title)
                        <div class="border-t border-slate-100 px-5 py-3 text-sm">
                            <p class="text-xs font-semibold text-slate-500">{{ $title }}</p>
                            <p class="whitespace-pre-line text-slate-900 {{ $field === 'issue' && $log->issue ? 'text-rose-700' : '' }}">{{ $log->$field ?: '-' }}</p>
                        </div>
                    @endforeach
                    <div class="flex items-center gap-4 border-t border-slate-100 px-5 py-4">
                        @can('workspace.worklog.edit')<button type="button" @click="edit = true" class="btn-primary">Ubah</button>@endcan
                        @can('workspace.worklog.delete')
                            <form method="POST" action="{{ route('workspace.worklog.destroy', $log) }}" data-confirm="Hapus jurnal tanggal ini?" data-confirm-title="Hapus jurnal" data-confirm-text="Hapus" data-confirm-tone="danger">
                                @csrf @method('DELETE')
                                <button class="link-danger">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endif

            @if ($marker === 'leave')
                <p class="border-t border-slate-100 p-5 text-sm text-slate-500">Anda {{ strtolower($day['kehadiran'] ?? 'cuti/sakit') }} pada tanggal ini, jurnal tidak perlu diisi.</p>
            @elseif ($log ? auth()->user()->can('workspace.worklog.edit') : auth()->user()->can('workspace.worklog.create'))
                <form method="POST" action="{{ route('workspace.worklog.store') }}" x-show="edit" x-cloak class="space-y-4 border-t border-slate-100 p-5">
                    @csrf
                    <input type="hidden" name="work_date" value="{{ $selected }}">
                    <div>
                        <label class="label">Aktivitas</label>
                        <textarea name="activity" rows="3" required class="input">{{ old('activity', $log?->activity) }}</textarea>
                    </div>
                    <div>
                        <label class="label">Hasil</label>
                        <textarea name="result" rows="3" class="input">{{ old('result', $log?->result) }}</textarea>
                    </div>
                    <div>
                        <label class="label">Kendala</label>
                        <textarea name="issue" rows="3" class="input">{{ old('issue', $log?->issue) }}</textarea>
                    </div>
                    <div>
                        <label class="label">Catatan</label>
                        <textarea name="notes" rows="2" class="input">{{ old('notes', $log?->notes) }}</textarea>
                    </div>
                    <div class="flex gap-3">
                        <button class="btn-primary">Simpan</button>
                        @if ($log)<button type="button" @click="edit = false" class="btn-secondary">Batal</button>@endif
                    </div>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
