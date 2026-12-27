<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Preview Import Diluar Jam Kerja</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')
        <p class="text-sm text-slate-600">{{ $name }}@if ($report['from']) · {{ $report['from'] }} s/d {{ $report['to'] }}@endif</p>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ([
                [$report['total'], 'Total baris', 'bg-slate-100 text-slate-700'],
                [$report['to_import'], 'Akan dibuat', 'bg-emerald-50 text-emerald-700'],
                [count($report['failed']), 'Gagal', 'bg-rose-50 text-rose-700'],
            ] as [$n, $label, $tone])
                <div class="card p-4 text-center">
                    <p class="text-2xl font-extrabold tabular-nums">{{ $n }}</p>
                    <p class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $tone }}">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        <p class="text-sm text-slate-600">Rincian: Dinas <strong>{{ $report['trips'] }}</strong> · Izin/Cuti/Sakit <strong>{{ $report['leaves'] }}</strong> · Lembur <strong>{{ $report['overtimes'] }}</strong></p>

        @if ($report['failed'])
            <div class="card overflow-x-auto">
                <p class="p-4 pb-0 text-sm font-semibold text-rose-700">Baris gagal (tidak diimpor)</p>
                <table class="table-modern">
                    <thead><tr><th>Baris</th><th>Karyawan</th><th>Tanggal</th><th>Alasan</th></tr></thead>
                    <tbody>
                        @foreach ($report['failed'] as $f)
                            <tr><td>{{ $f['row'] }}</td><td>{{ $f['employee'] }}</td><td>{{ $f['date'] }}</td><td>{{ $f['reason'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.reports.outside.import.store') }}" class="card space-y-4 p-5 sm:p-6" x-data="{ confirmed: false }">
            @csrf
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="confirm" value="1" required x-model="confirmed" class="mt-0.5 h-4 w-4 shrink-0 accent-indigo-600">
                <span>Data sudah benar. Pengajuan akan dibuat langsung berstatus disetujui (SPL lembur terbit otomatis).</span>
            </label>
            <div class="flex gap-3">
                <button class="btn-primary" :disabled="! confirmed">Import Sekarang</button>
                <a href="{{ route('admin.reports.outside-import') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
