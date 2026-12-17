<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3 no-print">
            <h2 class="page-title">Surat Perintah Lembur</h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.spl.index') }}" class="btn-secondary">Kembali</a>
                <button type="button" onclick="window.print()" class="btn-primary">Cetak</button>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            .no-print { display: none !important; }
            body * { visibility: hidden; }
            #spl-doc, #spl-doc * { visibility: visible; }
            #spl-doc { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: 0; }
        }
    </style>

    <div id="spl-doc" class="card mx-auto max-w-3xl space-y-6 p-8 text-sm">
        <div class="text-center">
            <p class="text-xs uppercase tracking-widest text-slate-500">Humora</p>
            <h3 class="mt-1 text-xl font-bold text-slate-900">SURAT PERINTAH LEMBUR</h3>
            <p class="font-mono text-slate-700">{{ $item->spl_number }}</p>
        </div>

        <table class="w-full text-left">
            <tbody class="divide-y divide-slate-100">
                <tr><th class="w-48 py-2 font-medium text-slate-500">Nama karyawan</th><td class="py-2">{{ $item->employee->name }}</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">ID karyawan</th><td class="py-2 font-mono">{{ $item->employee->employee_code }}</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Jabatan</th><td class="py-2">{{ $item->employee->position?->name ?? '-' }}</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Cabang</th><td class="py-2">{{ $item->employee->homeBranch()?->name ?? '-' }}</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Tanggal lembur</th><td class="py-2">{{ $item->work_date->translatedFormat('l, d F Y') }}</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Jam lembur</th><td class="py-2">{{ substr($item->start_time, 0, 5) }} – {{ substr($item->end_time, 0, 5) }} WIB</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Total jam</th><td class="py-2">{{ rtrim(rtrim(number_format($item->hours, 2), '0'), '.') }} jam</td></tr>
                <tr><th class="py-2 font-medium text-slate-500">Keperluan</th><td class="py-2">{{ $item->reason }}</td></tr>
            </tbody>
        </table>

        <div class="grid grid-cols-2 gap-6 pt-6 text-center">
            <div>
                <p class="text-slate-500">Diterbitkan oleh</p>
                <p class="mt-16 font-semibold text-slate-900">{{ $item->reviewer?->name ?? '________________' }}</p>
                <p class="text-xs text-slate-500">Tanggal terbit {{ $item->reviewed_at?->translatedFormat('d M Y') }}</p>
            </div>
            <div>
                <p class="text-slate-500">Karyawan yang diperintahkan</p>
                <p class="mt-16 font-semibold text-slate-900">{{ $item->employee->name }}</p>
            </div>
        </div>
    </div>
</x-app-layout>