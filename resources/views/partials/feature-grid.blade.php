{{-- Grid aplikasi 4x2 karyawan. Slot ke-8 membuka daftar lengkap (fitur + menu admin). Variabel: $groups --}}
@php
    $features = [
        ['riwayat.index', 'faceid', 'Absensi', 'bg-sky-50 text-sky-600'],
        ['riwayat.index', 'history', 'Riwayat Absensi', 'bg-sky-50 text-sky-600'],
        ['pengajuan.index', 'pencil-square', 'Pengajuan Absen', 'bg-sky-50 text-sky-600', ['jenis' => 'koreksi']],
        ['pengajuan.index', 'calendar-minus', 'Izin & Cuti', 'bg-indigo-50 text-indigo-600', ['jenis' => 'cuti']],
        ['pengajuan.index', 'stopwatch', 'Lembur', 'bg-violet-50 text-violet-600', ['jenis' => 'lembur']],
        ['pengajuan.index', 'briefcase', 'Dinas', 'bg-indigo-50 text-indigo-600', ['jenis' => 'dinas']],
    ];
@endphp
<section x-data="{ semua: false }" class="space-y-3">
    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Aplikasi</h2>
    <div class="grid grid-cols-4 gap-x-2 gap-y-5 sm:max-w-xl">
        @foreach ($features as $f)
            @php [$route, $icon, $label, $tone] = $f; $params = $f[4] ?? []; @endphp
            <a href="{{ route($route, $params) }}" class="group flex flex-col items-center gap-2 text-center">
                <span class="grid h-14 w-14 place-items-center rounded-2xl transition group-active:scale-95 group-hover:shadow-md {{ $tone }}">
                    <x-icon :name="$icon" class="h-7 w-7" />
                </span>
                <span class="text-xs font-semibold leading-tight text-slate-700">{{ $label }}</span>
            </a>
        @endforeach
        <a href="#pengumuman" class="group flex flex-col items-center gap-2 text-center">
            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-teal-50 text-teal-600 transition group-active:scale-95 group-hover:shadow-md"><x-icon name="megaphone" class="h-7 w-7" /></span>
            <span class="text-xs font-semibold leading-tight text-slate-700">Pengumuman</span>
        </a>
        <button type="button" @click="semua = true" class="group flex flex-col items-center gap-2 text-center">
            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-600 transition group-active:scale-95 group-hover:shadow-md"><x-icon name="layers" class="h-7 w-7" /></span>
            <span class="text-xs font-semibold leading-tight text-slate-700">Semua aplikasi</span>
        </button>
    </div>

    {{-- Daftar lengkap: klik "Semua aplikasi" --}}
    <div x-show="semua" x-cloak @keydown.escape.window="semua = false" @click.self="semua = false"
        class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center">
        <div class="card max-h-[85vh] w-full max-w-3xl space-y-6 overflow-y-auto p-5" role="dialog" aria-label="Semua aplikasi">
            <div class="flex items-center justify-between">
                <h2 class="page-title">Semua aplikasi</h2>
                <button type="button" @click="semua = false" class="btn-secondary btn-sm">Tutup</button>
            </div>

            <div class="grid grid-cols-4 gap-x-2 gap-y-5 sm:grid-cols-6">
                @foreach ($features as $f)
                    @php [$route, $icon, $label, $tone] = $f; $params = $f[4] ?? []; @endphp
                    <a href="{{ route($route, $params) }}" class="group flex flex-col items-center gap-2 text-center">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl transition group-hover:shadow-md {{ $tone }}">
                            <x-icon :name="$icon" class="h-7 w-7" />
                        </span>
                        <span class="text-xs font-semibold leading-tight text-slate-700">{{ $label }}</span>
                    </a>
                @endforeach
            </div>

            @include('partials.menu-grid', ['groups' => $groups])
        </div>
    </div>
</section>
