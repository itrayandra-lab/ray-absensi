<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Detail Nilai Assessment</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        <a href="{{ route('assessments.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali</a>

        <section class="card space-y-4 p-5">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600"><x-icon name="chart" class="h-6 w-6" /></span>
                <h3 class="min-w-0 font-semibold text-slate-900">{{ $assessment->title }}</h3>
            </div>

            {{-- Meta: hanya tampilkan yang terisi (nilai kosong/tanggal kosong tidak ditampilkan) --}}
            @if ($assessment->assessed_at || $assessment->score !== null)
                <div class="grid {{ $assessment->assessed_at && $assessment->score !== null ? 'grid-cols-2' : 'grid-cols-1' }} gap-3 rounded-xl bg-violet-50 p-4 text-center">
                    @if ($assessment->assessed_at)
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-violet-500">Tanggal</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $assessment->assessed_at->translatedFormat('l, d F Y') }}</p>
                        </div>
                    @endif
                    @if ($assessment->score !== null)
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-violet-500">Nilai</p>
                            <p class="mt-0.5 text-xl font-extrabold leading-tight text-violet-700">{{ rtrim(rtrim((string) $assessment->score, '0'), '.') }}</p>
                        </div>
                    @endif
                </div>
            @endif

            @if ($assessment->notes)
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Catatan</p>
                    <p class="mt-1.5 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm text-slate-800">{{ $assessment->notes }}</p>
                </div>
            @endif

            @if ($assessment->link)
                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-slate-200 p-4">
                    <a href="{{ $assessment->link }}" target="_blank" rel="noopener noreferrer" class="btn-primary btn-sm inline-flex shrink-0">Buka Link <x-icon name="arrow" class="h-3.5 w-3.5" /></a>
                    <span class="min-w-0 truncate text-xs text-slate-400" title="{{ $assessment->link }}">{{ parse_url($assessment->link, PHP_URL_HOST) ?: $assessment->link }}</span>
                </div>
            @endif

            @if (! $assessment->assessed_at && $assessment->score === null && ! $assessment->notes && ! $assessment->link)
                <p class="text-sm text-slate-400">Belum ada detail tambahan.</p>
            @endif
        </section>
    </div>
</x-app-layout>
