<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $label }} belum bisa dilakukan</h2>
    </x-slot>

    <div class="mx-auto max-w-md space-y-4">
        <div class="card space-y-4 p-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <x-icon name="alert" class="h-7 w-7" />
            </div>
            @if ($gagal['alasan'] === 'gps')
                <p class="text-base font-semibold text-slate-900">Lokasi belum terdeteksi</p>
                <p class="text-sm text-slate-600">Aktifkan GPS untuk melanjutkan absensi. Pastikan izin lokasi untuk browser sudah diberikan, lalu coba lagi.</p>
            @else
                <p class="text-base font-semibold text-slate-900">Di luar lokasi absensi</p>
                <p class="text-sm text-slate-600">{{ $gagal['alasan'] }}</p>
                <p class="text-sm text-slate-500">Pastikan Anda berada di lokasi kerja yang sesuai, lalu coba lagi.</p>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('home') }}" class="btn-secondary text-center">Kembali ke Home</a>
            <a href="{{ route('absen.lokasi', $gagal['jenis']) }}" class="btn-primary text-center">Coba lagi</a>
        </div>
    </div>
</x-app-layout>
