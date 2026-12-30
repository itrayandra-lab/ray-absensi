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
    unset($groups['Karyawan']); // diganti grid Semua Menu
    // Pengumuman sudah tampil di bagian Pengumuman, jadi tidak diulang di sini
    $unreadNotifications = $user->unreadNotifications()
        ->where('type', '!=', \App\Notifications\AnnouncementNotification::class)
        ->latest()->limit(5)->get();
    $announcements = \App\Models\Announcement::active()->limit(5)->get();
@endphp

<x-app-layout>
    <div class="space-y-5">
        @include('admin.partials.flash')

        {{-- Ditampilkan oleh resources/js/push.js saat izin notifikasi belum diberikan --}}
        <div id="push-enable" class="card hidden p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">Aktifkan notifikasi agar pengumuman baru langsung masuk ke perangkat Anda.</p>
                <button type="button" id="push-enable-btn" class="btn-primary btn-sm">Aktifkan notifikasi</button>
            </div>
        </div>

        {{-- Sapaan dan jam --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-600/20 sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative">
                <p class="text-sm font-medium text-indigo-100">{{ $greeting }},</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $user->name }}</h1>
                <p class="mt-2 text-sm text-indigo-100">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            @if (! $enrolled && $employee)
                <p class="relative mt-6 text-sm text-indigo-100">Absen belum bisa dilakukan. Cabang absen atau jam kerja Anda belum diatur. Hubungi HR.</p>
            @endif
        </section>

        {{-- Status absen hari ini --}}
        @if ($employee)
            @php
                // Work On hanya bisa sebelum Work Off; setelah itu jam masuk diajukan lewat pengajuan absen
                $canCheckIn = $enrolled && ! $todayAtt?->check_in_at && ! $todayAtt?->check_out_at;
                $canCheckOut = $enrolled && ! $todayAtt?->check_out_at;
            @endphp
            <section class="grid grid-cols-2 gap-3 sm:max-w-md">
                <{{ $canCheckIn ? 'a' : 'div' }} @if ($canCheckIn) href="{{ route('absen.lokasi', 'check_in') }}" @endif
                    class="card block p-4 transition {{ $canCheckIn ? 'ring-2 ring-indigo-500 hover:shadow-md active:scale-[0.98]' : '' }}">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Absen masuk hari ini</p>
                    @if ($todayAtt?->check_in_at)
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-600">{{ $todayAtt->check_in_at->format('H:i') }}</p>
                    @elseif (! $canCheckIn)
                        <p class="mt-1 text-sm text-slate-400">Belum absen</p>
                    @endif
                    @if ($canCheckIn)
                        <span class="mt-3 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm">Work On</span>
                    @endif
                </{{ $canCheckIn ? 'a' : 'div' }}>
                <{{ $canCheckOut ? 'a' : 'div' }} @if ($canCheckOut) href="{{ route('absen.lokasi', 'check_out') }}" @endif
                    class="card block p-4 transition {{ $canCheckOut ? 'ring-2 ring-indigo-500 hover:shadow-md active:scale-[0.98]' : '' }}">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Absen pulang hari ini</p>
                    @if ($todayAtt?->check_out_at)
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-indigo-600">{{ $todayAtt->check_out_at->format('H:i') }}</p>
                    @elseif (! $canCheckOut)
                        <p class="mt-1 text-sm text-slate-400">Belum absen</p>
                    @endif
                    @if ($canCheckOut)
                        <span class="mt-3 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm">Work Off</span>
                    @endif
                </{{ $canCheckOut ? 'a' : 'div' }}>
            </section>
            @if ($todayAtt?->approval_status === 'pending')
                <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span><b>Menunggu persetujuan HR.</b> {{ $todayAtt->approval_note }}</span></div>
            @endif
        @endif

        {{-- Pengumuman dari HR/admin --}}
        @if ($employee)
            @include('partials.feature-grid', ['groups' => $groups])
        @endif

        {{-- Selalu dirender supaya pengumuman baru bisa masuk langsung lewat Reverb (resources/js/live-announcements.js) --}}
        <section id="pengumuman" class="scroll-mt-20 space-y-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Pengumuman</h2>
            <div id="pengumuman-list" class="space-y-3">
                @foreach ($announcements as $announcement)
                    <article class="card p-4">
                        <p class="font-semibold text-slate-900">{{ $announcement->title }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($announcement->body, 120) }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $announcement->publish_at?->translatedFormat('d M Y') }}</p>
                        <a href="{{ route('pengumuman.show', $announcement) }}" class="link mt-2 inline-block text-sm">Baca selengkapnya</a>
                    </article>
                @endforeach
            </div>
            @if ($announcements->isEmpty())
                <p id="pengumuman-kosong" class="card p-4 text-sm text-slate-500">Belum ada pengumuman.</p>
            @endif
        </section>

        {{-- Notifikasi belum dibaca (absen bolong, pengingat cut-off) --}}
        @if ($unreadNotifications->isNotEmpty())
            <section class="space-y-2">
                @foreach ($unreadNotifications as $notification)
                    @php
                        $isSubmissionResult = $notification->type === \App\Notifications\SubmissionDecidedNotification::class;
                        $isApprovedResult = $isSubmissionResult && str_contains($notification->data['title'] ?? '', 'disetujui');
                    @endphp
                    <div class="{{ $isApprovedResult ? 'alert-success' : 'alert-warning' }} flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $notification->data['title'] }}</p>
                            <p class="text-sm">{{ $notification->data['body'] }}</p>
                            <p class="mt-0.5 text-xs opacity-75">{{ $notification->created_at->translatedFormat('d M Y H:i') }}</p>
                        </div>
                        <form method="POST" action="{{ route('notifikasi.read', $notification->id) }}">
                            @csrf
                            <button class="btn-secondary !py-2 !text-xs">{{ $isSubmissionResult ? 'Lihat pengajuan' : ($notification->data['url'] ? 'Buat pengajuan absen' : 'Tandai dibaca') }}</button>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Karyawan: menu lengkap ada di popup "Semua aplikasi". Tanpa data karyawan, menu langsung ditampilkan --}}
        @unless ($employee)
            @include('partials.menu-grid', ['groups' => $groups])
        @endunless
    </div>

    {{-- Popup verifikasi nomor WhatsApp sebulan sekali (OTP WAHA) --}}
    @include('profile.partials.whatsapp-otp-modal')
</x-app-layout>
