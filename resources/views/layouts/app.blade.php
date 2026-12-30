<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @auth
            @if (config('firebase_web.project_id'))
                <meta name="firebase-web-config" content="{{ json_encode(config('firebase_web')) }}">
            @endif
        @endauth
        <meta name="theme-color" content="#4f46e5">
        {{-- Hanya mode terang: abaikan mode gelap browser atau sistem --}}
        <meta name="color-scheme" content="only light">

        <title>{{ config('app.name', 'Humora') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('brand/favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('brand/favicon.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans">
        @php
            $pendingAttendance = 0;
            $pendingSubmissions = 0;
            $pendingProfileChanges = 0;
            $authUser = auth()->user();
            if ($authUser?->can('profil.approve')) {
                $pendingProfileChanges = \App\Models\ProfileChangeRequest::where('status', \App\Models\ProfileChangeRequest::STATUS_PENDING)->count();
            }
            if ($authUser?->isAdmin() && ($authUser->hasAllBranchAccess() || $authUser->branch_id)) {
                $navBranch = $authUser->hasAllBranchAccess() ? null : $authUser->branch_id;
                $pendingAttendance = \App\Models\Attendance::where('approval_status', \App\Models\Attendance::APPROVAL_PENDING)
                    ->when($navBranch, fn ($q) => $q->where('branch_id', $navBranch))->count();
                $reviewable = array_filter([
                    $authUser->can('submissions.review') ? [\App\Models\AttendanceCorrection::class, \App\Models\BusinessTrip::class, \App\Models\LeaveRequest::class] : [],
                    $authUser->can('overtime.review') ? [\App\Models\OvertimeRequest::class] : [],
                ]);
                foreach (array_merge(...$reviewable) as $model) {
                    $pendingSubmissions += $model::where('status', 'pending')
                        ->when($navBranch, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('branch_id', $navBranch)))->count();
                }
            }
        @endphp
        <div class="min-h-screen">

            {{-- Sidebar desktop --}}
            <aside class="hidden lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 border-r border-slate-200/70">
                <div class="w-full">@include('layouts.navigation', compact('pendingAttendance', 'pendingSubmissions', 'pendingProfileChanges'))</div>
            </aside>

            <div class="lg:pl-64">
                {{-- Top bar mobile --}}
                @php $isHome = request()->routeIs('home'); @endphp
                <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur lg:hidden">
                    @if ($isHome)
                        <img src="{{ asset('brand/logo.png') }}" alt="Humora" class="h-11 w-auto">
                        <div class="flex items-center gap-3">
                            <x-live-clock />
                            <x-notification-bell />
                        </div>
                    @else
                        <button type="button" onclick="history.length > 1 ? history.back() : location.href='{{ route('home') }}'" class="grid h-10 w-10 place-items-center text-slate-700" aria-label="Kembali">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                        </button>
                        <img src="{{ asset('brand/logo.png') }}" alt="Humora" class="h-11 w-auto">
                        <div class="flex items-center">
                            @stack('header-actions')
                            <x-notification-bell />
                        </div>
                    @endif
                </header>

                {{-- Bar atas desktop: jam dan notifikasi di pojok kanan atas --}}
                <div class="sticky top-0 z-20 hidden h-16 items-center justify-end border-b border-slate-200/70 bg-white/80 px-8 backdrop-blur lg:flex">
                    <div class="flex items-center gap-3">
                        @stack('header-actions')
                        <x-live-clock />
                        <x-notification-bell />
                    </div>
                </div>

                <main class="mx-auto max-w-[1800px] px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8 lg:pb-8">
                    @isset($header)
                        <div class="mb-6">{{ $header }}</div>
                    @endisset

                    {{ $slot }}
                </main>

                <footer class="pb-28 text-center text-xs text-slate-400 lg:pb-8">
                    <p class="hidden lg:block">Hak cipta &copy; {{ date('Y') }} raymaizing · Humora</p>
                </footer>
            </div>

            {{-- Menu bawah untuk tampilan HP --}}
            <x-bottom-nav />
        </div>

        <x-confirm-dialog />
    </body>
</html>
