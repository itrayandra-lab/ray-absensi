@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $isSuper = $user->role === \App\Models\User::ROLE_SUPER_ADMIN;

    $groups = [];
    if ($user->employee) {
        $groups['Karyawan'][] = ['route' => 'absen.show', 'icon' => 'clock', 'color' => 'indigo', 'title' => 'Absen Saya', 'desc' => 'Check-in / check-out dengan GPS dan selfie'];
        $groups['Karyawan'][] = ['route' => 'pengajuan.index', 'icon' => 'clipboard', 'color' => 'amber', 'title' => 'Pengajuan Saya', 'desc' => 'Koreksi absen, dinas luar kota, izin, cuti, atau sakit'];
    }
    if ($user->isAdmin()) {
        $groups['Absensi'][] = ['route' => 'admin.pengajuan.index', 'icon' => 'clipboard', 'color' => 'amber', 'title' => 'Persetujuan Pengajuan', 'desc' => 'Koreksi absen, dinas, dan izin/cuti/sakit'];
        $groups['Absensi'][] = ['route' => 'admin.attendances.index', 'icon' => 'clipboard', 'color' => 'amber', 'title' => 'Review Absensi', 'desc' => 'Approval absen di luar radius dan lupa check-out'];
        $groups['Absensi'][] = ['route' => 'admin.logs.index', 'icon' => 'clock', 'color' => 'indigo', 'title' => 'Log Absensi', 'desc' => 'Catatan absen semua karyawan, jam masuk dan pulang'];
        $groups['Absensi'][] = ['route' => 'admin.reports.index', 'icon' => 'chart', 'color' => 'emerald', 'title' => 'Rekap Bulanan', 'desc' => 'Rekap per karyawan dan export Excel'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.employees.index', 'icon' => 'users', 'color' => 'sky', 'title' => 'Karyawan', 'desc' => 'Data karyawan, cabang absen, dan jam kerja'];
    }
    if ($isSuper) {
        $groups['Data & Pengaturan'][] = ['route' => 'admin.companies.index', 'icon' => 'building', 'color' => 'violet', 'title' => 'Perusahaan', 'desc' => 'Daftar perusahaan'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.divisions.index', 'icon' => 'users', 'color' => 'sky', 'title' => 'Divisi', 'desc' => 'Contoh: Produksi, Marketing, Keuangan'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.holidays.index', 'icon' => 'calendar', 'color' => 'teal', 'title' => 'Hari Libur', 'desc' => 'Libur nasional dan libur khusus cabang'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.branches.index', 'icon' => 'building', 'color' => 'violet', 'title' => 'Cabang & Radius', 'desc' => 'Titik lokasi dan radius absen di peta'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.positions.index', 'icon' => 'briefcase', 'color' => 'rose', 'title' => 'Jabatan', 'desc' => 'Contoh: Staf, Supervisor, Manajer'];
        $groups['Data & Pengaturan'][] = ['route' => 'admin.work-schedules.index', 'icon' => 'calendar', 'color' => 'teal', 'title' => 'Template Jam Kerja', 'desc' => 'Contoh: Pabrik Sen–Jum 08–17, Marketing Sen–Sab 09–17'];
    }
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white',
        'amber' => 'bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white',
        'emerald' => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white',
        'sky' => 'bg-sky-50 text-sky-600 group-hover:bg-sky-600 group-hover:text-white',
        'violet' => 'bg-violet-50 text-violet-600 group-hover:bg-violet-600 group-hover:text-white',
        'rose' => 'bg-rose-50 text-rose-600 group-hover:bg-rose-600 group-hover:text-white',
        'teal' => 'bg-teal-50 text-teal-600 group-hover:bg-teal-600 group-hover:text-white',
    ];
@endphp

<x-app-layout>
    <div class="space-y-8">
        @include('admin.partials.flash')

        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-600/20 sm:p-8"
            x-data="{ now: new Date(), init() { setInterval(() => this.now = new Date(), 1000) } }">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-6">
                <div>
                    <p class="text-sm font-medium text-indigo-100">{{ $greeting }},</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $user->name }}</h1>
                    <p class="mt-2 text-sm text-indigo-100" x-text="now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })">{{ now()->translatedFormat('l, d F Y') }}</p>
                </div>
                <div class="font-mono text-4xl font-bold tabular-nums tracking-tight sm:text-5xl"
                    x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':')">{{ now()->format('H:i:s') }}</div>
            </div>
            @if ($user->employee)
                <a href="{{ route('absen.show') }}" class="relative mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 active:scale-[0.98]">
                    <x-icon name="clock" class="h-5 w-5" /> Absen sekarang
                    <x-icon name="arrow" class="h-4 w-4" />
                </a>
            @endif
        </section>

        {{-- Status absen hari ini (karyawan) --}}
        @if ($user->employee)
            @php
                $todayAtt = \App\Models\Attendance::where('employee_id', $user->employee->id)->whereDate('work_date', now()->toDateString())->first();
            @endphp
            <section class="grid grid-cols-2 gap-3 sm:max-w-md">
                <div class="card p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Check-in hari ini</p>
                    <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $todayAtt?->check_in_at ? 'text-emerald-600' : 'text-slate-300' }}">{{ $todayAtt?->check_in_at?->format('H:i') ?? '--:--' }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Check-out hari ini</p>
                    <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $todayAtt?->check_out_at ? 'text-indigo-600' : 'text-slate-300' }}">{{ $todayAtt?->check_out_at?->format('H:i') ?? '--:--' }}</p>
                </div>
            </section>
        @endif

        {{-- Perlu tindakan (admin) --}}
        @if ($user->isAdmin() && ($isSuper || $user->branch_id))
            @php
                $scopeBranch = $isSuper ? null : $user->branch_id;
                $needAttendance = \App\Models\Attendance::where('approval_status', \App\Models\Attendance::APPROVAL_PENDING)
                    ->when($scopeBranch, fn ($q) => $q->where('branch_id', $scopeBranch))->count();
                $needSubmission = 0;
                foreach ([\App\Models\AttendanceCorrection::class, \App\Models\BusinessTrip::class, \App\Models\LeaveRequest::class] as $m) {
                    $needSubmission += $m::where('status', 'pending')
                        ->when($scopeBranch, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('branch_id', $scopeBranch)))->count();
                }
            @endphp
            <section>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-400">Perlu tindakan</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('admin.attendances.index', ['filter' => 'pending']) }}" class="card flex items-center justify-between p-5 transition hover:border-indigo-200 hover:shadow-md">
                        <span><span class="block text-3xl font-extrabold tabular-nums {{ $needAttendance ? 'text-amber-600' : 'text-slate-300' }}">{{ $needAttendance }}</span><span class="text-sm text-slate-500">Absensi menunggu review</span></span>
                        <x-icon name="arrow" class="h-5 w-5 text-slate-300" />
                    </a>
                    <a href="{{ route('admin.pengajuan.index') }}" class="card flex items-center justify-between p-5 transition hover:border-indigo-200 hover:shadow-md">
                        <span><span class="block text-3xl font-extrabold tabular-nums {{ $needSubmission ? 'text-amber-600' : 'text-slate-300' }}">{{ $needSubmission }}</span><span class="text-sm text-slate-500">Pengajuan menunggu persetujuan</span></span>
                        <x-icon name="arrow" class="h-5 w-5 text-slate-300" />
                    </a>
                </div>
            </section>
        @endif

        {{-- Menu --}}
        @foreach ($groups as $label => $items)
            <section>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($items as $item)
                        <a href="{{ route($item['route']) }}" class="group card flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl transition {{ $tones[$item['color']] }}">
                                <x-icon :name="$item['icon']" class="h-6 w-6" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-slate-900">{{ $item['title'] }}</span>
                                <span class="mt-0.5 block text-sm leading-snug text-slate-500">{{ $item['desc'] }}</span>
                            </span>
                            <x-icon name="arrow" class="mt-1 h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-app-layout>
