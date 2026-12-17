@php
    $typeLabel = ['check_in' => 'Absen masuk', 'check_out' => 'Absen pulang', 'both' => 'Absen masuk & pulang'];
@endphp

<div class="space-y-2">
    <h4 class="text-sm font-semibold text-slate-600">Riwayat pengajuan absen</h4>
    @forelse ($rows as $row)
        <div class="card flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
            <div class="min-w-0">
                <p class="font-semibold text-slate-900">{{ $row->work_date->translatedFormat('l, d M Y') }}</p>
                <p class="text-slate-600">{{ $typeLabel[$row->type] ?? $row->type }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusTone[$row->status] }}">{{ $statusLabel[$row->status] }}</span>
                <a href="{{ route('pengajuan.correction.show', $row) }}"
                    class="rounded-lg border border-indigo-200 px-3 py-1.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Detail</a>
            </div>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada pengajuan absen. Pengajuan yang Anda buat akan muncul di sini.</p>
    @endforelse
</div>
