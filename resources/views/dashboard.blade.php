@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $groups = \App\Support\AppMenu::groups($user);

    // Perlu tindakan: hanya untuk pengguna yang punya izin review, sesuai cakupan cabangnya
    $canReviewAttendance = $user->can('attendance.review');
    $canReviewSubmissions = $user->can('submissions.review');
    $scopeBranch = $user->hasAllBranchAccess() ? null : $user->branch_id;
    $needAttendance = $canReviewAttendance
        ? \App\Models\Attendance::where('approval_status', \App\Models\Attendance::APPROVAL_PENDING)
            ->when($scopeBranch, fn ($q) => $q->where('branch_id', $scopeBranch))->count()
        : 0;
    $needSubmission = 0;
    if ($canReviewSubmissions) {
        foreach ([\App\Models\AttendanceCorrection::class, \App\Models\BusinessTrip::class, \App\Models\LeaveRequest::class] as $m) {
            $needSubmission += $m::where('status', 'pending')
                ->when($scopeBranch, fn ($q) => $q->whereHas('employee', fn ($e) => $e->inBranch($scopeBranch)))->count();
        }
    }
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
        </section>

        {{-- Perlu tindakan (ringkasan admin) --}}
        @if ($canReviewAttendance || $canReviewSubmissions)
            <section>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-400">Perlu tindakan</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($canReviewAttendance)
                        <a href="{{ route('admin.attendances.index', ['filter' => 'pending', 'semua_tanggal' => 1]) }}" class="card flex items-center justify-between p-5 transition hover:border-indigo-200 hover:shadow-md">
                            <span><span class="block text-3xl font-extrabold tabular-nums {{ $needAttendance ? 'text-amber-600' : 'text-slate-300' }}">{{ $needAttendance }}</span><span class="text-sm text-slate-500">Absensi menunggu persetujuan</span></span>
                            <x-icon name="arrow" class="h-5 w-5 text-slate-300" />
                        </a>
                    @endif
                    @if ($canReviewSubmissions)
                        <a href="{{ route('admin.pengajuan.index') }}" class="card flex items-center justify-between p-5 transition hover:border-indigo-200 hover:shadow-md">
                            <span><span class="block text-3xl font-extrabold tabular-nums {{ $needSubmission ? 'text-amber-600' : 'text-slate-300' }}">{{ $needSubmission }}</span><span class="text-sm text-slate-500">Pengajuan menunggu persetujuan</span></span>
                            <x-icon name="arrow" class="h-5 w-5 text-slate-300" />
                        </a>
                    @endif
                </div>
            </section>
        @endif

        {{-- Menu --}}
        @include('partials.menu-grid', ['groups' => $groups])
    </div>
</x-app-layout>
