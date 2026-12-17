<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Cut-off Payroll</h2>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @include('admin.partials.flash')

            <section class="card space-y-3 p-5">
                <p class="text-sm text-slate-600">
                    Tanggal cut-off menentukan batas periode absensi. Contoh untuk tanggal 25: periode 26 November sampai 25 Desember
                    masuk periode Desember 2026. Pengingat cut-off untuk admin dan tanggal kunci absensi mengikuti pengaturan ini.
                </p>
                <p class="text-sm">
                    Tanggal cut-off saat ini:
                    <span class="font-semibold text-slate-900">tanggal {{ $cutoffDay }}</span>
                </p>
            </section>

            <form method="POST" action="{{ route('admin.settings.cutoff.update') }}" class="card grid gap-4 p-5 sm:grid-cols-3 sm:items-end"
                data-confirm="Ubah tanggal cut-off? Pengingat dan saran tanggal kunci akan mengikuti tanggal baru." data-confirm-title="Ubah cut-off" data-confirm-text="Simpan" data-confirm-tone="danger">
                @csrf
                @method('PUT')
                <div class="sm:col-span-2">
                    <label class="label" for="cutoff_day">Tanggal cut-off</label>
                    <input type="number" id="cutoff_day" name="cutoff_day" min="1" max="28" value="{{ old('cutoff_day', $cutoffDay) }}" required class="input">
                    <p class="mt-1 text-xs text-slate-500">Isi 1 sampai 28. Nilai 25 berarti periode gaji 26–25.</p>
                    @error('cutoff_day')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <button class="btn-primary w-full">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
