<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $division->exists ? 'Edit Divisi' : 'Tambah Divisi' }}</h2>
    </x-slot>

    <div>
        <div class="max-w-xl">
            @include('admin.partials.flash')

            <form method="POST" action="{{ $division->exists ? route('admin.divisions.update', $division) : route('admin.divisions.store') }}"
                class="card space-y-5 p-5 sm:p-6">
                @csrf
                @if ($division->exists) @method('PUT') @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Kode</label>
                        <input name="code" value="{{ old('code', $division->code) }}" required maxlength="10" class="input">
                    </div>
                    <div>
                        <label class="label">Nama divisi</label>
                        <input name="name" value="{{ old('name', $division->name) }}" required class="input">
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.divisions.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
