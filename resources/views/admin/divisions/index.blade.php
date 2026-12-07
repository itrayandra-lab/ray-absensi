<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Divisi</h2>
            <a href="{{ route('admin.divisions.create') }}" class="btn-primary">+ Divisi</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama atau kode divisi'])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Karyawan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($divisions as $division)
                            <tr>
                                <td class="font-mono text-xs">{{ $division->code }}</td>
                                <td class="font-medium">{{ $division->name }}</td>
                                <td>{{ $division->employees_count }}</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.divisions.edit', $division) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.divisions.destroy', $division) }}" class="inline" data-confirm="Hapus divisi ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus divisi" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada divisi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $divisions])
            </div>
        </div>
    </div>
</x-app-layout>
