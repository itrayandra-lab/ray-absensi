<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $role->exists ? 'Edit role '.$role->name : 'Buat role' }}</h2>
    </x-slot>

    <div>
        <div class=" space-y-4">
            @include('admin.partials.flash')
            @if ($errors->any())
                <div class="alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="card p-5 sm:p-6 space-y-6">
                @csrf
                @if ($role->exists) @method('PUT') @endif

                @if (! $role->exists)
                    <div>
                        <label class="label" for="name">Nama role</label>
                        <input id="name" name="name" value="{{ old('name') }}" required placeholder="contoh: supervisor_cabang" class="input font-mono">
                        <p class="hint mt-2">Huruf kecil dan garis bawah. Tidak bisa diubah setelah dibuat.</p>
                    </div>
                @else
                    <p class="text-sm text-slate-600">Nama role: <span class="font-mono font-medium">{{ $role->name }}</span></p>
                @endif

                <div x-data="{ q: '' }">
                    <p class="label">Hak akses</p>
                    <input type="search" x-model="q" placeholder="Cari hak akses..." class="input mt-2" autocomplete="off">
                    <div class="mt-3 space-y-3">
                        @foreach ($permissions as $permission)
                            <label class="flex items-start gap-3 text-sm"
                                x-show="!q || @js(strtolower($permission->name.' '.($descriptions[$permission->name] ?? ''))).includes(q.toLowerCase())">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                    @checked(in_array($permission->name, old('permissions', $granted)))
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600">
                                <span>
                                    <span class="font-mono font-medium">{{ $permission->name }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $descriptions[$permission->name] ?? '' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.roles.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
