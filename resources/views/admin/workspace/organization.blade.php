<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Bagan Organisasi</h2>
            @can('master.manage')<a href="{{ route('admin.positions.index') }}" class="btn-secondary">Atur jabatan</a>@endcan
        </div>
    </x-slot>
    <div class="space-y-4">
        @include('admin.partials.list-toolbar', ['placeholder' => 'Cari jabatan'])
        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Jabatan</th><th>Atasan</th><th>Jumlah</th><th>Pemegang jabatan</th></tr></thead>
                <tbody>
                    @forelse ($items as $position)
                        <tr>
                            <td class="font-medium">{{ $position->name }}</td>
                            <td>{{ $position->parent?->name ?? '-' }}</td>
                            <td>{{ $position->employees_count }}</td>
                            <td class="text-slate-600">{{ $holders->get($position->id, collect())->pluck('name')->join(', ') ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada jabatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $items])
        </div>
    </div>
</x-app-layout>
