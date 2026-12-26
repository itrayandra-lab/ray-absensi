<x-app-layout>
    <x-slot name="header"><h2 class="page-title">Detail Jurnal Kerja</h2></x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        <section class="card space-y-3 p-5 text-sm">
            <p class="font-semibold text-slate-900">{{ $worklog->work_date->translatedFormat('l, d F Y') }}</p>
            <p><span class="text-slate-500">Aktivitas:</span><br>{!! nl2br(e($worklog->activity)) !!}</p>
            <p><span class="text-slate-500">Hasil:</span><br>{!! nl2br(e($worklog->result ?: '-')) !!}</p>
            <p><span class="text-slate-500">Kendala:</span><br>{!! nl2br(e($worklog->issue ?: '-')) !!}</p>
            <p><span class="text-slate-500">Catatan:</span><br>{!! nl2br(e($worklog->notes ?: '-')) !!}</p>
        </section>
        <div class="flex items-center gap-4">
            <a href="{{ route('workspace.worklog') }}" class="btn-secondary">Kembali</a>
            @can('workspace.worklog.delete')
                <form method="POST" action="{{ route('workspace.worklog.destroy', $worklog) }}" data-confirm="Hapus jurnal ini?" data-confirm-title="Hapus jurnal" data-confirm-text="Hapus" data-confirm-tone="danger">
                    @csrf @method('DELETE')
                    <button class="link-danger">Hapus</button>
                </form>
            @endcan
        </div>
    </div>
</x-app-layout>
