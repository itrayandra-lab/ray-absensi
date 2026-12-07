<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Hari Libur</h2>
    </x-slot>

    <div>
        <div class="max-w-5xl space-y-5">
            @include('admin.partials.flash')

            {{-- Tambah hari libur --}}
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="card space-y-4 p-5"
                x-data="{ scope: '{{ old('scope', 'national') }}' }">
                @csrf
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Tambah hari libur</h3>
                    <p class="hint">Hari libur nasional berlaku untuk semua cabang. Hari libur cabang hanya untuk cabang yang dipilih.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-3">
                        <label class="label" for="holiday-date">Tanggal</label>
                        <input id="holiday-date" type="date" name="date" value="{{ old('date') }}" required class="input">
                    </div>
                    <div class="lg:col-span-5">
                        <label class="label" for="holiday-name">Nama libur</label>
                        <input id="holiday-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hari Raya Idul Fitri" class="input">
                    </div>
                    <div class="lg:col-span-4">
                        <label class="label" for="holiday-scope">Berlaku untuk</label>
                        <select id="holiday-scope" name="scope" x-model="scope" class="input">
                            <option value="national">Semua cabang (nasional)</option>
                            <option value="branch">Cabang tertentu</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-6" x-show="scope === 'branch'" x-cloak>
                        <label class="label" for="holiday-branch">Cabang</label>
                        <select id="holiday-branch" name="branch_id" class="input" :disabled="scope !== 'branch'">
                            <option value="">Pilih cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button class="btn-primary">Tambah hari libur</button>
                </div>
            </form>

            {{-- Daftar hari libur --}}
            @include('admin.partials.list-toolbar', [
                'placeholder' => 'Cari nama libur atau cabang',
                'filters' => [['name' => 'scope', 'label' => 'Berlaku untuk', 'options' => ['national' => 'Nasional', 'branch' => 'Cabang']]],
            ])

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama libur</th>
                            <th>Berlaku untuk</th>
                            <th class="text-right"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($holidays as $holiday)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <div class="font-medium text-slate-900">{{ $holiday->date->translatedFormat('d M Y') }}</div>
                                    <div class="text-xs text-slate-500">{{ $holiday->date->translatedFormat('l') }}</div>
                                </td>
                                <td class="font-medium text-slate-900">{{ $holiday->name }}</td>
                                <td>
                                    @if ($holiday->branch)
                                        <span class="badge-amber">{{ $holiday->branch->name }}</span>
                                    @else
                                        <span class="badge-green">Nasional</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" class="inline"
                                        data-confirm="Hapus hari libur ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus hari libur" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada hari libur. Tambahkan lewat form di atas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $holidays])
            </div>
        </div>
    </div>
</x-app-layout>
