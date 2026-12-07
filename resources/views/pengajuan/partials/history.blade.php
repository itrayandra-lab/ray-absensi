<div class="space-y-2">
    <h4 class="text-sm font-semibold text-slate-600">{{ $title }}</h4>
    @forelse ($rows as $row)
        <div class="card flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
            <div>
                <div class="font-medium text-slate-900">{{ $labelFn($row) }}</div>
                @if ($row->{$note})
                    <div class="text-xs text-slate-500">Catatan: {{ $row->{$note} }}</div>
                @endif
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusTone[$row->status] }}">{{ $statusLabel[$row->status] }}</span>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada pengajuan. Pengajuan yang Anda buat akan muncul di sini.</p>
    @endforelse
</div>
