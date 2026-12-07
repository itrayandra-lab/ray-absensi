<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Kunci Absensi</h2>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @include('admin.partials.flash')

            <section class="card space-y-3 p-5">
                <p class="text-sm text-slate-600">
                    Setelah dikunci, data absen pada tanggal yang terkunci tidak bisa diubah: tidak bisa diedit, tidak bisa disetujui,
                    dan tidak bisa Work On atau Work Off. Pengajuan yang sudah masuk sebelum kunci terakhir tetap bisa diputuskan.
                </p>
                <p class="text-sm">
                    Kunci saat ini:
                    @if ($current)
                        <span class="font-semibold text-slate-900">sampai {{ $current->locked_through->translatedFormat('d F Y') }}</span>
                    @else
                        <span class="font-semibold text-rose-600">belum ada</span>
                    @endif
                </p>
                <p class="text-sm text-slate-600">
                    Absen tanpa Work Off yang belum dikunci: <span class="font-semibold text-slate-900">{{ $openMissing }}</span>
                </p>
            </section>

            <form method="POST" action="{{ route('admin.locks.store') }}" class="card grid gap-4 p-5 sm:grid-cols-3 sm:items-end"
                data-confirm="Kunci absensi sampai tanggal ini? Data tidak bisa diubah lagi." data-confirm-title="Kunci absensi" data-confirm-text="Kunci" data-confirm-tone="danger">
                @csrf
                <div class="sm:col-span-2">
                    <label class="label">Kunci sampai tanggal</label>
                    <input type="date" name="locked_through" value="{{ old('locked_through', $suggested) }}" required class="input"
                        max="{{ now()->toDateString() }}" @if ($current) min="{{ $current->locked_through->copy()->addDay()->toDateString() }}" @endif>
                    <p class="mt-1 text-xs text-slate-500">Biasanya tanggal cut-off payroll (25) bulan yang sudah berlalu.</p>
                </div>
                <div>
                    <button class="btn-primary w-full">Kunci absensi</button>
                </div>
            </form>

            <section class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Dikunci sampai</th>
                            <th>Oleh</th>
                            <th>Waktu kunci</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $lock)
                            <tr>
                                <td class="font-medium">{{ $lock->locked_through->translatedFormat('d F Y') }}</td>
                                <td>{{ $lock->locker?->name ?? '-' }}</td>
                                <td>{{ $lock->created_at->translatedFormat('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-slate-500">Belum pernah ada kunci.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
