{{-- Grid aplikasi 4x2 karyawan. Slot ke-8 membuka daftar lengkap (fitur + menu admin). Variabel: $groups --}}
@php
    $features = [
        // Link eksternal (URL), hanya untuk user yang punya izin rayacademy.view
        [\App\Support\AppMenu::RAYACADEMY_URL, 'brand/icon-rayacademy.png', 'RayAcademy', 'bg-emerald-50 text-emerald-600', [], 'rayacademy.view'],
        ['riwayat.index', 'history', 'Riwayat Absensi', 'bg-sky-50 text-sky-600'],
        ['kalender.index', 'calendar', 'Kalender', 'bg-teal-50 text-teal-600', [], 'kalender.view'],
        ['pengajuan.index', 'inbox', 'Pengajuan', 'bg-amber-50 text-amber-600'],
        ['muslim.index', 'mosque', 'Muslim Daily', 'bg-emerald-50 text-emerald-600'],
        [\App\Support\AppMenu::ERP_URL, 'brand/favicon-lunaray.png', 'ERP', 'bg-indigo-50 text-indigo-600', [], 'erp.view'],
        ['workspace.worklog', 'clipboard', 'Jurnal Kerja', 'bg-indigo-50 text-indigo-600', [], 'workspace.worklog.view'],
        ['workspace.tasks', 'inbox', 'Tugas', 'bg-amber-50 text-amber-600', [], 'workspace.task.view'],
        ['workspace.organization', 'briefcase', 'Organisasi', 'bg-violet-50 text-violet-600', [], 'workspace.organization.view'],
        ['assessments.index', 'chart', 'Nilai Assessment', 'bg-violet-50 text-violet-600'],
        ['payslips.index', 'clipboard', 'Slip Gaji', 'bg-indigo-50 text-indigo-600'],
        ['loans.index', 'inbox', 'Pinjaman', 'bg-emerald-50 text-emerald-600'],
        ['deductions.index', 'chart', 'Potongan Rutin', 'bg-rose-50 text-rose-600'],
        // Terakhir: tidak masuk 6 slot grid Home, hanya di "Semua aplikasi"
        ['absen.show', 'clock', 'Absensi', 'bg-indigo-50 text-indigo-600'],
        ['kontak.index', 'users', 'Kontak', 'bg-sky-50 text-sky-600', [], 'kontak.view'],
    ];
    $features = array_values(array_filter($features, fn ($f) => ! isset($f[5]) || collect(explode('|', $f[5]))->contains(fn ($p) => auth()->user()->can($p))));
    // Home tetap 2 baris (4 kolom: 6 aplikasi + Pengumuman + Semua aplikasi). Pengajuan dan Organisasi hanya di "Semua aplikasi".
    // Urutan di atas = prioritas: yang tidak muat di 6 slot hanya tampil di "Semua aplikasi".
    $homeFeatures = array_slice(array_values(array_filter($features, fn ($f) => ! in_array($f[0], ['pengajuan.index', 'workspace.organization'], true))), 0, 6);
@endphp
<section x-data="{ semua: false }" class="space-y-3">
    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Aplikasi</h2>
    <div class="grid grid-cols-4 gap-x-2 gap-y-5 sm:max-w-xl">
        @foreach ($homeFeatures as $f)
            @php [$route, $icon, $label, $tone] = $f; $params = $f[4] ?? []; @endphp
            @if ($route)
                <a href="{{ str_starts_with($route, 'http') ? $route : route($route, $params) }}" class="group flex flex-col items-center gap-2 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl transition group-active:scale-95 group-hover:shadow-md {{ $tone }}">
                        @if (str_ends_with($icon, '.png'))<img src="{{ asset($icon) }}" alt="" class="h-7 w-7 rounded-md object-contain">@else<x-icon :name="$icon" class="h-7 w-7" />@endif
                    </span>
                    <span class="text-xs font-semibold leading-tight text-slate-700">{{ $label }}</span>
                </a>
            @else
                {{-- Menu belum aktif: tampil saja, tidak bisa diklik --}}
                <div class="flex flex-col items-center gap-2 text-center opacity-60" aria-disabled="true" title="Segera hadir">
                    <span class="relative grid h-14 w-14 cursor-not-allowed place-items-center rounded-2xl {{ $tone }}">
                        <x-icon :name="$icon" class="h-7 w-7" />
                        <span class="absolute -right-2 -top-1 rounded-full bg-slate-400 px-1.5 py-px text-[9px] font-bold leading-tight text-white">Segera</span>
                    </span>
                    <span class="text-xs font-semibold leading-tight text-slate-500">{{ $label }}</span>
                </div>
            @endif
        @endforeach
        {{-- Pengumuman disembunyikan dari grid utama (tetap 2 baris); ada di popup "Semua aplikasi" --}}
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
                    @if ($route)
                        <a href="{{ str_starts_with($route, 'http') ? $route : route($route, $params) }}" class="group flex flex-col items-center gap-2 text-center">
                            <span class="grid h-14 w-14 place-items-center rounded-2xl transition group-hover:shadow-md {{ $tone }}">
                                @if (str_ends_with($icon, '.png'))<img src="{{ asset($icon) }}" alt="" class="h-7 w-7 rounded-md object-contain">@else<x-icon :name="$icon" class="h-7 w-7" />@endif
                            </span>
                            <span class="text-xs font-semibold leading-tight text-slate-700">{{ $label }}</span>
                        </a>
                    @else
                        <div class="flex flex-col items-center gap-2 text-center opacity-60" aria-disabled="true" title="Segera hadir">
                            <span class="relative grid h-14 w-14 cursor-not-allowed place-items-center rounded-2xl {{ $tone }}">
                                <x-icon :name="$icon" class="h-7 w-7" />
                                <span class="absolute -right-2 -top-1 rounded-full bg-slate-400 px-1.5 py-px text-[9px] font-bold leading-tight text-white">Segera</span>
                            </span>
                            <span class="text-xs font-semibold leading-tight text-slate-500">{{ $label }}</span>
                        </div>
                    @endif
                @endforeach
                <a href="#pengumuman" @click="semua = false" class="group flex flex-col items-center gap-2 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-teal-50 text-teal-600 transition group-hover:shadow-md"><x-icon name="megaphone" class="h-7 w-7" /></span>
                    <span class="text-xs font-semibold leading-tight text-slate-700">Pengumuman</span>
                </a>
            </div>

            @include('partials.menu-grid', ['groups' => $groups])
        </div>
    </div>
</section>
