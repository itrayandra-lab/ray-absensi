<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $item->exists ? 'Edit' : 'Tambah' }} {{ $title }}</h2>
    </x-slot>

    <div>
        <div class="">
            @include('admin.partials.flash')

            <form method="POST" action="{{ $item->exists ? route($routePrefix.'.update', $item) : route($routePrefix.'.store') }}"
                class="card p-5 sm:p-6 space-y-5">
                @csrf
                @if ($item->exists) @method('PUT') @endif

                <div>
                    <label class="label">Nama {{ strtolower($title) }}</label>
                    <input name="name" value="{{ old('name', $item->name) }}" required class="input">
                </div>

                @isset($parents)
                    <div>
                        <label class="label">Atasan (level di atas jabatan ini)</label>
                        <select name="parent_id" class="input">
                            <option value="">Tidak ada (level tertinggi)</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected(old('parent_id', $item->parent_id) == $parent->id)>{{ $parent->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Contoh: Head IT beratasan Direktur, Staf IT beratasan Head IT.</p>
                    </div>
                @endisset

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route($routePrefix.'.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
