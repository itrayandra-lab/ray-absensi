{{-- Menu aksi per baris karyawan: Detail, Edit, Hapus --}}
<x-dropdown align="right" width="48">
    <x-slot name="trigger">
        <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm">
            Aksi
            <x-icon name="chevron" class="ms-1 inline h-3.5 w-3.5" />
        </button>
    </x-slot>
    <x-slot name="content">
        <x-dropdown-link :href="route('admin.employees.show', $employee)">Detail</x-dropdown-link>
        <x-dropdown-link :href="route('admin.employees.edit', $employee)">Edit</x-dropdown-link>
        <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}"
            data-confirm="Hapus karyawan ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus karyawan" data-confirm-text="Hapus" data-confirm-tone="danger">
            @csrf @method('DELETE')
            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-rose-600 transition hover:bg-rose-50">Hapus</button>
        </form>
    </x-slot>
</x-dropdown>
