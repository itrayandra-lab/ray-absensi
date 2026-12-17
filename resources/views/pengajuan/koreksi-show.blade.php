<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Detail pengajuan absen</h2>
            <p class="text-sm text-slate-500">{{ $correction->work_date->translatedFormat('l, d M Y') }}</p>
        </div>
    </x-slot>

    @php
        $statusLabel = ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $statusTone = ['pending' => 'text-amber-700 bg-amber-50', 'approved' => 'text-emerald-700 bg-emerald-50', 'rejected' => 'text-rose-700 bg-rose-50'];
        $typeLabel = ['check_in' => 'Absen masuk', 'check_out' => 'Absen pulang', 'both' => 'Absen masuk & pulang'];
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        <a href="{{ route('pengajuan.index', ['jenis' => 'koreksi']) }}" class="btn-secondary inline-flex !px-3 !py-2">‹ Kembali ke pengajuan</a>

        <section class="card space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-base font-semibold text-slate-900">{{ $typeLabel[$correction->type] ?? $correction->type }}</p>
                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $statusTone[$correction->status] }}">{{ $statusLabel[$correction->status] }}</span>
            </div>

            <dl class="grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <dt class="text-sm text-slate-500">Diajukan: masuk</dt>
                    <dd class="font-mono text-lg font-semibold text-slate-900">{{ $correction->claimed_check_in ? substr($correction->claimed_check_in, 0, 5) : '–' }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <dt class="text-sm text-slate-500">Diajukan: pulang</dt>
                    <dd class="font-mono text-lg font-semibold text-slate-900">{{ $correction->claimed_check_out ? substr($correction->claimed_check_out, 0, 5) : '–' }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <dt class="text-sm text-slate-500">Tercatat: masuk</dt>
                    <dd class="font-mono text-lg font-semibold text-slate-900">{{ $recorded?->check_in_at?->format('H:i') ?? '–' }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <dt class="text-sm text-slate-500">Tercatat: pulang</dt>
                    <dd class="font-mono text-lg font-semibold text-slate-900">{{ $recorded?->check_out_at?->format('H:i') ?? '–' }}</dd>
                </div>
            </dl>

            <div>
                <p class="text-sm font-medium text-slate-500">Alasan</p>
                <p class="mt-1 text-base text-slate-800">{{ $correction->reason }}</p>
            </div>

            <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-500">
                <span>Dikirim {{ $correction->created_at->translatedFormat('d M Y, H:i') }}</span>
                @if ($correction->reviewed_at)
                    <span>Diproses {{ $correction->reviewed_at->translatedFormat('d M Y, H:i') }}</span>
                @endif
                @if ($correction->attachment_path)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($correction->attachment_path) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600">Lihat lampiran</a>
                @endif
            </div>

            @if ($correction->reviewed_note)
                <p class="rounded-xl bg-slate-50 p-4 text-base text-slate-700">Catatan HR: {{ $correction->reviewed_note }}</p>
            @endif
        </section>
    </div>
</x-app-layout>
