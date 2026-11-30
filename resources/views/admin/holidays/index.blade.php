<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Hari Libur</h2>
    </x-slot>

    <div>
        <div class="max-w-4xl space-y-6">
            @include('admin.partials.flash')

            <form method="POST" action="{{ route('admin.holidays.store') }}" class="card grid gap-4 p-5 sm:grid-cols-5 sm:items-end"
                x-data="{ scope: '{{ old('scope', 'national') }}' }">
                @csrf
                <div>
                    <label class="label">Tanggal</label>
                    <input type="date" name="date" value="{{ old('date') }}" required class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Nama libur</label>
                    <input name="name" value="{{ old('name') }}" required placeholder="Contoh: Hari Raya Idul Fitri" class="input">
                </div>
                <div>
                    <label class="label">Berlaku untuk</label>
                    <select name="scope" x-model="scope" class="input">
                        <option value="national">Nasional</option>
                        <option value="branch">Cabang tertentu</option>
                    </select>
                </div>
                <div>
                    <label class="label">Cabang</label>
                    <select name="branch_id" class="input" :disabled="scope !== 'branch'">
                        <option value="">—</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-5">
                    <button class="btn-primary">Tambah hari libur</button>
                </div>
            </form>

            @include('admin.partials.list-toolbar', [
    'placeholder' => 'Cari nama libur atau cabang',
    'filters' => [['name' => 'scope', 'label' => 'Berlaku untuk', 'options' => ['national' => 'Nasional', 'branch' => 'Cabang']]],
])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama</th>
                            <th>Berlaku untuk</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($holidays as $holiday)
                            <tr>
                                <td>{{ $holiday->date->translatedFormat('l, d F Y') }}</td>
                                <td class="font-medium">{{ $holiday->name }}</td>
                                <td>{{ $holiday->branch?->name ?? 'Nasional' }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada hari libur.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $holidays])
            </div>
        </div>
    </div>
</x-app-layout>
