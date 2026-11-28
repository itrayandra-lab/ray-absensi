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
    <body class="font-sans text-slate-900">
        <div class="relative min-h-screen overflow-hidden bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800">
            <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-24 h-96 w-96 rounded-full bg-fuchsia-400/20 blur-3xl"></div>

            <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
                <a href="/" class="mb-6 flex flex-col items-center gap-3 text-white">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/30 backdrop-blur">
                        <x-icon name="clock" class="h-7 w-7" />
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight">Ray-Attendance</span>
                </a>

                <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl shadow-indigo-950/30 sm:p-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-xs text-white/70">&copy; {{ date('Y') }} Ray-Attendance</p>
            </div>
        </div>
    </body>
</html>
