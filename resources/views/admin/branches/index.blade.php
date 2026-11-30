<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Cabang & Radius</h2>
            <a href="{{ route('admin.branches.create') }}" class="btn-primary">+ Cabang</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-5xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama atau alamat cabang'])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Perusahaan</th>
                            <th>Nama</th>
                            <th>Koordinat</th>
                            <th>Radius</th>
                            <th>Karyawan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($branches as $branch)
                            <tr>
                                <td>{{ $branch->companies->pluck('nama')->implode(', ') ?: '-' }}</td>
                                <td>{{ $branch->name }}<div class="text-xs text-slate-500">{{ $branch->address }}</div></td>
                                <td>{{ $branch->latitude }}, {{ $branch->longitude }}</td>
                                <td>{{ $branch->radius_meter }} m</td>
                                <td>{{ $branch->employees_count }}</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.branches.edit', $branch) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" class="inline" onsubmit="return confirm('Hapus cabang ini?')">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada cabang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $branches])
            </div>
        </div>
    </div>
</x-app-layout>
