<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#4f46e5">

        <title>{{ config('app.name', 'Ray-Attendance') }}</title>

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
        <div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen">

            {{-- Sidebar desktop --}}
            <aside class="hidden lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 border-r border-slate-200/70">
                <div class="w-full">@include('layouts.navigation', compact('pendingAttendance', 'pendingSubmissions'))</div>
            </aside>

            {{-- Sidebar mobile (drawer) --}}
            <div x-cloak x-show="sidebar" class="lg:hidden fixed inset-0 z-40 flex" role="dialog" aria-modal="true">
                <div x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
                <div x-show="sidebar" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                    class="relative w-72 max-w-[85%] shadow-2xl">
                    @include('layouts.navigation', compact('pendingAttendance', 'pendingSubmissions'))
                </div>
            </div>

            <div class="lg:pl-64">
                {{-- Top bar mobile --}}
                <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur lg:hidden">
                    <button @click="sidebar = true" class="-ml-2 grid h-10 w-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
                        <x-icon name="menu" class="h-6 w-6" />
                    </button>
                    <span class="font-bold tracking-tight text-slate-900">Ray<span class="text-indigo-600">Attendance</span></span>
                </header>

                <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    @isset($header)
                        <div class="mb-6">{{ $header }}</div>
                    @endisset

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
