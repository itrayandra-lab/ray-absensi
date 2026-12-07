<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">{{ $title }}</h2>
            <a href="{{ route($routePrefix.'.create') }}" class="btn-primary">+ {{ $title }}</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama '.strtolower($title)])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Jumlah karyawan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td class="font-medium">{{ $item->name }}</td>
                                <td>{{ $item->employees_count }}</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route($routePrefix.'.edit', $item) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route($routePrefix.'.destroy', $item) }}" class="inline" data-confirm="Hapus data ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus data" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-10 text-center text-slate-500">Belum ada data {{ strtolower($title) }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $items])
            </div>
        </div>
    </div>
</x-app-layout>
