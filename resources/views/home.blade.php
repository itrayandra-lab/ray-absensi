@php
    $user = auth()->user();
    $employee = $user->employee;
    $enrolled = $employee?->isEnrolled() ?? false;
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $todayAtt = $employee
        ? \App\Models\Attendance::where('employee_id', $employee->id)->whereDate('work_date', now()->toDateString())->first()
        : null;
    $groups = \App\Support\AppMenu::groups($user);
@endphp

<x-app-layout>
    <div class="space-y-8">
        @include('admin.partials.flash')

        {{-- Sapaan dan jam --}}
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
            @if ($enrolled)
                <a href="{{ route('absen.show') }}" class="relative mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 active:scale-[0.98]">
                    <x-icon name="clock" class="h-5 w-5" /> Absen sekarang
                    <x-icon name="arrow" class="h-4 w-4" />
                </a>
            @elseif ($employee)
                <p class="relative mt-6 text-sm text-indigo-100">Absen belum bisa dilakukan. Cabang absen atau jam kerja Anda belum diatur. Hubungi HR.</p>
            @endif
        </section>

        {{-- Status absen hari ini --}}
        @if ($employee)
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
            @if ($todayAtt?->approval_status === 'pending')
                <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span><b>Menunggu review HR.</b> {{ $todayAtt->approval_note }}</span></div>
            @endif
        @endif

        {{-- Menu aksi: masuk ke masing-masing fitur --}}
        @include('partials.menu-grid', ['groups' => $groups])
    </div>
</x-app-layout>
