@php
    $user = Auth::user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="flex h-full flex-col bg-white">
    {{-- Brand --}}
    <a href="{{ route('home') }}" class="flex items-center px-5 h-16 shrink-0">
        <img src="{{ asset('brand/logo.png') }}" alt="Humora" class="h-12 w-auto">
    </a>

    {{-- Menu --}}
    <nav class="flex-1 overflow-y-auto px-3 pb-4">
        <x-nav-item :href="route('home')" icon="home" :active="request()->routeIs('home')">Home</x-nav-item>

        @if ($user->employee)
            <x-nav-item :href="route('riwayat.index')" icon="clock" :active="request()->routeIs('riwayat.*')">Absensi</x-nav-item>
            <x-nav-item :href="route('pengajuan.index')" icon="inbox" :active="request()->routeIs('pengajuan.*')">Pengajuan Saya</x-nav-item>
        @endif

        @if ($user->isAdmin())
            @can('dashboard.view')
                <x-nav-item :href="route('dashboard')" icon="chart" :active="request()->routeIs('dashboard')">Dashboard</x-nav-item>
            @endcan
            <div class="nav-section">Absensi</div>
            @can('attendance.review')
                <x-nav-item :href="route('admin.attendances.index', ['filter' => 'pending'])" icon="clipboard" :active="request()->routeIs('admin.attendances.*')" :badge="$pendingAttendance ?? 0">Persetujuan Absensi</x-nav-item>
            @endcan
            @canany(['submissions.review', 'overtime.review'])
                <x-nav-item :href="route('admin.pengajuan.index')" icon="inbox" :active="request()->routeIs('admin.pengajuan.*')" :badge="$pendingSubmissions ?? 0">Persetujuan</x-nav-item>
            @endcan
            @can('profil.approve')
                <x-nav-item :href="route('admin.profile-changes.index')" icon="users" :active="request()->routeIs('admin.profile-changes.*')" :badge="$pendingProfileChanges ?? 0">Persetujuan Perubahan Data</x-nav-item>
            @endcan
            @can('spl.view')
                <x-nav-item :href="route('admin.spl.index')" icon="clipboard" :active="request()->routeIs('admin.spl.*')">Surat Perintah Lembur</x-nav-item>
            @endcan
            @can('attendance.logs.view')
                <x-nav-item :href="route('admin.logs.index')" icon="clock" :active="request()->routeIs('admin.logs.*')">Log Absensi</x-nav-item>
            @endcan
            @can('reports.view')
                <x-nav-item :href="route('admin.reports.index')" icon="chart" :active="request()->routeIs('admin.reports.index')">Rekap Bulanan</x-nav-item>
                <x-nav-item :href="route('admin.reports.outside')" icon="calendar" :active="request()->routeIs('admin.reports.outside')">Rekap Diluar Jam Kerja</x-nav-item>
            @endcan
            @can('attendance.lock')
                <x-nav-item :href="route('admin.locks.index')" icon="lock" :active="request()->routeIs('admin.locks.*')">Kunci Absensi</x-nav-item>
            @endcan

            @canany(['workspace.monitor.view', 'workspace.organization.view'])
                <div class="nav-section">Ruang Kerja</div>
            @endcanany
            @can('workspace.monitor.view')
                <x-nav-item :href="route('admin.workspace.worklogs')" icon="clipboard" :active="request()->routeIs('admin.workspace.worklogs', 'admin.workspace.employee')">Pantau Jurnal Kerja</x-nav-item>
                <x-nav-item :href="route('admin.workspace.tasks')" icon="inbox" :active="request()->routeIs('admin.workspace.tasks')">Pantau Tugas</x-nav-item>
            @endcan
            @can('workspace.organization.view')
                <x-nav-item :href="route('admin.workspace.organization')" icon="building" :active="request()->routeIs('admin.workspace.organization')">Bagan Organisasi</x-nav-item>
            @endcan

            @canany(['employees.manage', 'announcements.manage', 'assessments.manage', 'attendance.location_events'])
                <div class="nav-section">Data</div>
            @endcanany
            @can('employees.manage')
                <x-nav-item :href="route('admin.employees.index')" icon="users" :active="request()->routeIs('admin.employees.*')">Karyawan</x-nav-item>
            @endcan
            @can('announcements.manage')
                <x-nav-item :href="route('admin.announcements.index')" icon="clipboard" :active="request()->routeIs('admin.announcements.*')">Pengumuman</x-nav-item>
            @endcan
            @can('assessments.manage')
                <x-nav-item :href="route('admin.assessments.index')" icon="chart" :active="request()->routeIs('admin.assessments.*')">Nilai Assessment</x-nav-item>
            @endcan
            @can('attendance.location_events')
                <x-nav-item :href="route('admin.location-events.index')" icon="pin" :active="request()->routeIs('admin.location-events.*')">Event</x-nav-item>
            @endcan

            @canany(['branches.manage', 'master.manage', 'holidays.manage', 'settings.cutoff'])
                <div class="nav-section">Pengaturan</div>
            @endcanany
            @can('settings.cutoff')
                <x-nav-item :href="route('admin.settings.cutoff.index')" icon="calendar" :active="request()->routeIs('admin.settings.cutoff.*')">Cut-off Payroll</x-nav-item>
            @endcan
            @can('branches.manage')
                <x-nav-item :href="route('admin.branches.index')" icon="pin" :active="request()->routeIs('admin.branches.*')">Cabang &amp; Radius</x-nav-item>
            @endcan
            @can('master.manage')
                <x-nav-item :href="route('admin.work-schedules.index')" icon="calendar" :active="request()->routeIs('admin.work-schedules.*')">Jam Kerja</x-nav-item>
            @endcan
            @can('holidays.manage')
                <x-nav-item :href="route('admin.holidays.index')" icon="sun" :active="request()->routeIs('admin.holidays.*')">Hari Libur</x-nav-item>
            @endcan
             @can('master.manage')
                <x-nav-item :href="route('admin.overtime-calculation.index')" icon="stopwatch" :active="request()->routeIs('admin.overtime-calculation.*')">Settings Jam Lembur</x-nav-item>
            @endcan
            @can('master.manage')
                <div class="nav-section">Organisasi</div>
                <x-nav-item :href="route('admin.companies.index')" icon="building" :active="request()->routeIs('admin.companies.*')">Perusahaan</x-nav-item>
                <x-nav-item :href="route('admin.divisions.index')" icon="users" :active="request()->routeIs('admin.divisions.*')">Divisi</x-nav-item>
                <x-nav-item :href="route('admin.positions.index')" icon="briefcase" :active="request()->routeIs('admin.positions.*')">Jabatan</x-nav-item>
            @endcan

            @canany(['users.manage', 'roles.manage'])
                <div class="nav-section">Akses</div>
            @endcanany
            @can('users.manage')
                <x-nav-item :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">Pengguna &amp; Akses</x-nav-item>
            @endcan
            @can('roles.manage')
                <x-nav-item :href="route('admin.roles.index')" icon="briefcase" :active="request()->routeIs('admin.roles.*')">Role &amp; Hak Akses</x-nav-item>
            @endcan
            @can('users.manage')
                <x-nav-item :href="route('admin.whatsapp-verifications.index')" icon="check" :active="request()->routeIs('admin.whatsapp-verifications.*')">Verifikasi WhatsApp</x-nav-item>
            @endcan
        @endif
    </nav>

    {{-- User --}}
    <div class="border-t border-slate-100 p-3 space-y-1">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 transition">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ $initials }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-800">{{ $user->name }}</span>
                <span class="block truncate text-xs text-slate-500">{{ $user->email }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-item w-full hover:!bg-rose-50 hover:!text-rose-600">
                <x-icon name="logout" class="h-5 w-5" /> Keluar
            </button>
        </form>
    </div>
</div>
