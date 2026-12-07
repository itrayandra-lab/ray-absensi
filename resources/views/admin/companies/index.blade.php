<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Perusahaan</h2>
            <a href="{{ route('admin.companies.create') }}" class="btn-primary">+ Perusahaan</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-5xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama, kode, email, atau telepon perusahaan'])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Kontak</th>
                            <th>Karyawan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($companies as $company)
                            <tr>
                                <td class="font-mono text-xs">{{ $company->code }}</td>
                                <td class="font-medium">{{ $company->nama }}</td>
                                <td>{{ $company->email ?? '-' }}<div class="text-xs text-slate-500">{{ $company->phone }}</div></td>
                                <td>{{ $company->employees_count }}</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.companies.edit', $company) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.companies.destroy', $company) }}" class="inline" data-confirm="Hapus perusahaan ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus perusahaan" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada perusahaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $companies])
            </div>
        </div>
    </div>
</x-app-layout>
