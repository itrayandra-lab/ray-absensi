<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Profil</h2>
    </x-slot>

    @php
        $rowClass = 'flex items-center gap-4 p-4 transition hover:bg-slate-50 active:bg-slate-100';
        $iconClass = 'grid h-11 w-11 shrink-0 place-items-center rounded-2xl';
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        {{-- Kartu identitas --}}
        <section class="-mx-4 flex items-center gap-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-5 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl font-bold text-white shadow-md shadow-indigo-500/30">{{ $initials }}</span>
            <div class="min-w-0">
                <h3 class="truncate text-lg font-bold text-slate-900">{{ $user->name }}</h3>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 font-semibold text-indigo-700">{{ $roleLabel }}</span>
                    @if ($employee)<span class="font-mono text-slate-500">ID {{ $employee->employee_code }}</span>@endif
                </div>
            </div>
        </section>

        {{-- Daftar menu --}}
        <p class="px-1 -mb-3 text-xs font-semibold uppercase tracking-wider text-slate-400 sm:px-0">Akun</p>
        <section class="-mx-4 divide-y divide-slate-100 bg-white sm:mx-0 sm:overflow-hidden sm:rounded-2xl sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            @can('dashboard.view')
                <a href="{{ route('dashboard') }}" class="{{ $rowClass }}">
                    <span class="{{ $iconClass }} bg-violet-50 text-violet-600"><x-icon name="chart" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-slate-900">Dashboard</span>
                        <span class="block text-sm text-slate-500">Ringkasan dan menu admin</span>
                    </span>
                    <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
                </a>
            @endcan

            <a href="{{ route('profile.personal') }}" class="{{ $rowClass }}">
                <span class="{{ $iconClass }} bg-indigo-50 text-indigo-600"><x-icon name="user" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-slate-900">Data Diri</span>
                    <span class="block truncate text-sm text-slate-500">
                        {{ $employee ? 'Nama, tanggal lahir, alamat, dan kontak' : 'Belum terhubung ke data karyawan' }}
                    </span>
                </span>
                <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
            </a>

            <a href="{{ route('profile.identity') }}" class="{{ $rowClass }}">
                <span class="{{ $iconClass }} bg-rose-50 text-rose-600"><x-icon name="clipboard" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-slate-900">Identitas & Rekening</span>
                    <span class="block truncate text-sm text-slate-500">
                        {{ $employee ? 'NIK, NPWP, rekening bank, dan BPJS' : 'Belum terhubung ke data karyawan' }}
                    </span>
                </span>
                <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
            </a>

            <a href="{{ route('profile.employee') }}" class="{{ $rowClass }}">
                <span class="{{ $iconClass }} bg-sky-50 text-sky-600"><x-icon name="briefcase" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-slate-900">Kepegawaian</span>
                    <span class="block truncate text-sm text-slate-500">
                        {{ $employee ? 'ID karyawan, perusahaan, divisi, jabatan, dan cabang absen' : 'Belum terhubung ke data karyawan' }}
                    </span>
                </span>
                <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
            </a>

            @can('akun.setting')
                <a href="{{ route('profile.security') }}" class="{{ $rowClass }}">
                    <span class="{{ $iconClass }} bg-emerald-50 text-emerald-600"><x-icon name="lock" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-slate-900">Setting Akun</span>
                        <span class="block text-sm text-slate-500">Ganti password, lupa password, dan hapus akun</span>
                    </span>
                    <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
                </a>
            @endcan

            @can('kontak.view')
                <a href="{{ route('kontak.index') }}" class="{{ $rowClass }}">
                    <span class="{{ $iconClass }} bg-amber-50 text-amber-600"><x-icon name="user" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-slate-900">Direktori Kontak</span>
                        <span class="block text-sm text-slate-500">Nama, telepon, dan email karyawan</span>
                    </span>
                    <x-icon name="chevron" class="h-4 w-4 -rotate-90 text-slate-400" />
                </a>
            @endcan
        </section>

        {{-- Logout --}}
        <p class="px-1 -mb-3 text-xs font-semibold uppercase tracking-wider text-slate-400 sm:px-0">Sesi</p>
        <section class="-mx-4 bg-white sm:mx-0 sm:overflow-hidden sm:rounded-2xl sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $rowClass }} w-full text-left">
                    <span class="{{ $iconClass }} bg-rose-50 text-rose-600"><x-icon name="logout" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-rose-600">Keluar</span>
                        <span class="block text-sm text-slate-500">Keluar dari akun ini</span>
                    </span>
                </button>
            </form>
        </section>
    </div>
</x-app-layout>
