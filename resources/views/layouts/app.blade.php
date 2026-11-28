<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#4f46e5">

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
            $authUser = auth()->user();
            if ($authUser?->isAdmin() && ($authUser->role === \App\Models\User::ROLE_SUPER_ADMIN || $authUser->branch_id)) {
                $navBranch = $authUser->role === \App\Models\User::ROLE_SUPER_ADMIN ? null : $authUser->branch_id;
                $pendingAttendance = \App\Models\Attendance::where('approval_status', \App\Models\Attendance::APPROVAL_PENDING)
                    ->when($navBranch, fn ($q) => $q->where('branch_id', $navBranch))->count();
                foreach ([\App\Models\AttendanceCorrection::class, \App\Models\BusinessTrip::class, \App\Models\LeaveRequest::class] as $model) {
                    $pendingSubmissions += $model::where('status', 'pending')
                        ->when($navBranch, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('branch_id', $navBranch)))->count();
                }
            }
        @endphp
        <div class="min-h-screen">

            {{-- Sidebar desktop --}}
            <aside class="hidden lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 border-r border-slate-200/70">
                <div class="w-full">@include('layouts.navigation', compact('pendingAttendance', 'pendingSubmissions'))</div>
            </aside>

            <div class="lg:pl-64">
                {{-- Top bar mobile --}}
                <header class="sticky top-0 z-20 flex h-16 items-center border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur lg:hidden">
                    <img src="{{ asset('brand/logo.png') }}" alt="Humora" class="h-11 w-auto">
                </header>

                <main class="mx-auto max-w-7xl px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8 lg:pb-8">
                    @isset($header)
                        <div class="mb-6">{{ $header }}</div>
                    @endisset

                    {{ $slot }}
                </main>

                <footer class="pb-28 text-center text-xs text-slate-400 lg:pb-8">
                    Hak cipta &copy; {{ date('Y') }} raymaizing · Humora
                </footer>
            </div>

            {{-- Menu bawah untuk tampilan HP --}}
            <x-bottom-nav />
        </div>
    </body>
</html>
