<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Nilai Assessment</h2>
    </x-slot>

    {{-- Kartu seperti Muslim Daily: klik kartu membuka halaman detail --}}
    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')

        {{-- Banner ringkasan di atas (seperti Daily Verse di Muslim Daily) --}}
        @php
            $scores = $assessments->pluck('score')->filter(fn ($s) => $s !== null);
            $average = $scores->isNotEmpty() ? rtrim(rtrim((string) number_format($scores->avg(), 2, '.', ''), '0'), '.') : null;
            $latest = $assessments->first();
        @endphp
        <section class="rounded-2xl border border-violet-100 bg-violet-50 p-5 text-center shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-violet-600">Ringkasan Assessment</p>
            @if ($assessments->isNotEmpty())
                <p class="mt-2 text-lg font-semibold text-slate-900">
                    {{ $assessments->count() }} nilai assessment tercatat
                    @if ($average !== null) · Rata-rata {{ $average }} @endif
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    Terakhir: {{ $latest->title }}@if ($latest->assessed_at) ({{ $latest->assessed_at->translatedFormat('d M Y') }}) @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">Klik kartu untuk melihat detail dan link terkait.</p>
            @else
                <p class="mt-2 text-lg font-semibold text-slate-900">Belum ada nilai assessment</p>
                <p class="mt-1 text-sm text-slate-600">Nilai assessment Anda akan tampil di sini setelah diinput oleh admin/HR.</p>
            @endif
        </section>

        @if ($assessments->isNotEmpty())
            <div class="grid grid-cols-2 gap-3">
                @foreach ($assessments as $assessment)
                    <a href="{{ route('assessments.show', $assessment) }}" class="card flex flex-col p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-violet-50 text-violet-600"><x-icon name="chart" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">{{ $assessment->title }}</span>
                        @if ($assessment->assessed_at || $assessment->score !== null)
                            <span class="mt-0.5 block text-xs text-slate-500">
                                @if ($assessment->assessed_at) {{ $assessment->assessed_at->translatedFormat('d M Y') }} @endif
                                @if ($assessment->assessed_at && $assessment->score !== null) · @endif
                                @if ($assessment->score !== null)
                                    Nilai {{ rtrim(rtrim((string) $assessment->score, '0'), '.') }}
                                @endif
                            </span>
                        @endif
                        @if ($assessment->notes)
                            <span class="mt-1 line-clamp-2 block text-xs text-slate-400">{{ $assessment->notes }}</span>
                        @endif
                        <span class="link mt-3 inline-flex items-center gap-1 text-xs">Lihat detail <x-icon name="arrow" class="h-3.5 w-3.5" /></span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="card p-10 text-center text-sm text-slate-500">Belum ada nilai assessment.</div>
        @endif
    </div>
</x-app-layout>
