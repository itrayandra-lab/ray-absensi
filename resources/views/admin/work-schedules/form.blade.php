<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $schedule->exists ? 'Edit Pengaturan Jam Kerja' : 'Tambah Pengaturan Jam Kerja' }}</h2>
    </x-slot>

    @php
        $dayNames = \App\Models\WorkSchedule::DAY_LONG;
        $old = old('days');
        // Nilai dari form (saat validasi gagal) atau dari data tersimpan
        $rows = [];
        foreach ($dayNames as $num => $label) {
            $saved = $hours[$num];
            $rows[$num] = [
                'active' => is_array($old) ? ! empty($old[$num]['active']) : $saved['active'],
                'start' => is_array($old) ? ($old[$num]['start'] ?? $saved['start']) : $saved['start'],
                'end' => is_array($old) ? ($old[$num]['end'] ?? $saved['end']) : $saved['end'],
            ];
        }
    @endphp

    <div>
        <div class="max-w-2xl">
            @include('admin.partials.flash')

            <form method="POST" action="{{ $schedule->exists ? route('admin.work-schedules.update', $schedule) : route('admin.work-schedules.store') }}"
                class="card p-5 sm:p-6 space-y-6">
                @csrf
                @if ($schedule->exists) @method('PUT') @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Nama template</label>
                        <input name="name" value="{{ old('name', $schedule->name) }}" required placeholder="Contoh: Pabrik" class="input">
                    </div>
                    <div>
                        <label class="label">Toleransi terlambat (menit)</label>
                        <input type="number" name="late_tolerance_minutes" min="0" max="180"
                            value="{{ old('late_tolerance_minutes', $schedule->late_tolerance_minutes ?? 0) }}" required class="input">
                        <p class="hint">Berlaku untuk semua hari dalam template ini.</p>
                    </div>
                </div>

                <div>
                    <label class="label">Jam kerja per hari</label>
                    <p class="hint mb-3">Centang hari kerja, lalu atur jam masuk dan pulang untuk hari itu. Hari yang tidak dicentang dianggap libur.</p>

                    <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200">
                        @foreach ($dayNames as $num => $label)
                            <div class="grid grid-cols-[1fr_auto] items-center gap-3 p-3 sm:grid-cols-[9rem_1fr_1fr] sm:gap-4"
                                x-data="{ on: {{ $rows[$num]['active'] ? 'true' : 'false' }} }">
                                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-800">
                                    <input type="checkbox" name="days[{{ $num }}][active]" value="1" x-model="on"
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $label }}
                                </label>

                                <div class="col-span-2 grid grid-cols-2 gap-3 sm:col-span-2" x-show="on" x-cloak>
                                    <div>
                                        <span class="mb-1 block text-xs text-slate-500 sm:hidden">Masuk</span>
                                        <input type="time" name="days[{{ $num }}][start]" value="{{ $rows[$num]['start'] }}" :required="on" class="input">
                                    </div>
                                    <div>
                                        <span class="mb-1 block text-xs text-slate-500 sm:hidden">Pulang</span>
                                        <input type="time" name="days[{{ $num }}][end]" value="{{ $rows[$num]['end'] }}" :required="on" class="input">
                                    </div>
                                </div>

                                <p class="text-sm text-slate-400 sm:col-span-2" x-show="!on" x-cloak>Libur</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.work-schedules.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
