<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Event</h2>
    </x-slot>

    <div>
        <div class="max-w-6xl space-y-6">
            @include('admin.partials.flash')

            <p class="text-sm text-slate-600">
                Dipakai saat karyawan dari beberapa cabang berkumpul di satu lokasi. Selama tanggal event, semua karyawan
                bisa absen di cabang yang dipilih (tetap dalam radius cabang itu).
            </p>

            <section class="card p-5">
                <form method="POST" action="{{ route('admin.location-events.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @csrf
                    <div class="lg:col-span-2">
                        <label class="label">Nama event</label>
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" class="input" placeholder="Contoh: Gathering Akhir Tahun">
                    </div>
                    <div>
                        <label class="label">Cabang</label>
                        <select name="branch_id" required class="input">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Mulai</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Selesai</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" required class="input">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-5">
                        <button class="btn-primary">Tambah lokasi event</button>
                    </div>
                </form>
                @error('end_date') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </section>

            <section class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Cabang</th>
                            <th>Tanggal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($events as $event)
                            <tr>
                                <td class="font-medium">{{ $event->name }}</td>
                                <td>{{ $event->branch->name ?? '—' }}</td>
                                <td class="font-mono text-sm">{{ $event->start_date->format('d/m/Y') }} – {{ $event->end_date->format('d/m/Y') }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.location-events.destroy', $event) }}" class="inline" data-confirm="Hapus lokasi event ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus lokasi event" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-sm font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada lokasi event.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
