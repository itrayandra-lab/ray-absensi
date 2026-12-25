<x-app-layout>
    <x-slot name="header">@include('workspace._header', ['title' => 'Jurnal Kerja'])</x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        @include('admin.partials.flash')

        @canany(['workspace.worklog.create', 'workspace.worklog.edit'])
        <form method="POST" action="{{ route('workspace.worklog.store') }}" class="card space-y-4 p-5">
            @csrf
            <div>
                <label class="label">Tanggal</label>
                <input type="date" name="work_date" value="{{ old('work_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="input">
            </div>
            <div>
                <label class="label">Aktivitas</label>
                <textarea name="activity" rows="3" required class="input">{{ old('activity', $today?->activity) }}</textarea>
            </div>
            <div>
                <label class="label">Hasil</label>
                <textarea name="result" rows="3" class="input">{{ old('result', $today?->result) }}</textarea>
            </div>
            <div>
                <label class="label">Kendala</label>
                <textarea name="issue" rows="3" class="input">{{ old('issue', $today?->issue) }}</textarea>
            </div>
            <div>
                <label class="label">Catatan</label>
                <textarea name="notes" rows="2" class="input">{{ old('notes', $today?->notes) }}</textarea>
            </div>
            <button class="btn-primary">Simpan</button>
            <p class="text-xs text-slate-500">Satu jurnal per hari. Menyimpan tanggal yang sama memperbarui isinya (perlu izin edit).</p>
        </form>
        @endcanany

        <section class="card divide-y divide-slate-100">
            @forelse ($logs as $log)
                <div class="space-y-1 p-4 text-sm">
                    <p class="font-semibold text-slate-900">
                        @can('workspace.worklog.detail')<a href="{{ route('workspace.worklog.show', $log) }}" class="link">{{ $log->work_date->translatedFormat('l, d M Y') }}</a>@else{{ $log->work_date->translatedFormat('l, d M Y') }}@endcan
                    </p>
                    <p><span class="text-slate-500">Aktivitas:</span> {{ $log->activity }}</p>
                    @if ($log->result)<p><span class="text-slate-500">Hasil:</span> {{ $log->result }}</p>@endif
                    @if ($log->issue)<p class="text-rose-700"><span class="text-slate-500">Kendala:</span> {{ $log->issue }}</p>@endif
                    @if ($log->notes)<p><span class="text-slate-500">Catatan:</span> {{ $log->notes }}</p>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">Belum ada jurnal kerja.</p>
            @endforelse
        </section>
        {{ $logs->links() }}
    </div>
</x-app-layout>
