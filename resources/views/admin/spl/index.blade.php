<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Surat Perintah Lembur</h2>
        </div>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')

        <form method="GET" class="card grid grid-cols-2 items-end gap-3 p-4 text-sm sm:flex sm:flex-wrap" data-live-filter>
            <div>
                <label class="label" for="spl-from">Dari tanggal</label>
                <input id="spl-from" type="date" name="from" value="{{ $from->toDateString() }}" class="input !w-auto">
            </div>
            <div>
                <label class="label" for="spl-to">Sampai tanggal</label>
                <input id="spl-to" type="date" name="to" value="{{ $to->toDateString() }}" class="input !w-auto">
            </div>
            <div class="col-span-2 sm:min-w-[14rem] sm:flex-1">
                <label class="label" for="spl-q">Cari</label>
                <input id="spl-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, ID karyawan, atau nomor SPL" class="input">
            </div>
            <a href="{{ url()->current() }}" class="btn-secondary">Reset</a>
        </form>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>No. SPL</th>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Cabang</th>
                        <th>Jam lembur</th>
                        <th class="text-right">Jam</th>
                        <th>Disetujui oleh</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="font-mono text-xs">{{ $item->spl_number }}</td>
                            <td class="whitespace-nowrap">{{ $item->work_date->translatedFormat('d M Y') }}</td>
                            <td>
                                <div class="font-medium text-slate-900">{{ $item->employee->name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $item->employee->employee_code }}</div>
                            </td>
                            <td>{{ $item->employee->homeBranch()?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap">{{ substr($item->start_time, 0, 5) }}–{{ substr($item->end_time, 0, 5) }}</td>
                            <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($item->hours, 2), '0'), '.') }}</td>
                            <td>{{ $item->reviewer?->name ?? '-' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.spl.show', $item) }}" class="btn-secondary !py-1 !text-xs">Lihat & cetak</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada SPL pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $items])
        </div>
    </div>
</x-app-layout>