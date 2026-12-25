<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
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
    <body class="font-sans text-slate-900">
        <div class="relative min-h-screen overflow-hidden bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800">
            <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-24 h-96 w-96 rounded-full bg-fuchsia-400/20 blur-3xl"></div>

            <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
                <a href="/" class="mb-6 flex flex-col items-center">
                    <span class="rounded-2xl bg-white px-5 py-3 shadow-xl shadow-indigo-950/30">
                        <img src="{{ asset('brand/logo.png') }}" alt="Humora" class="h-12 w-auto">
                    </span>
                </a>

                <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl shadow-indigo-950/30 sm:p-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-xs text-white/70">Hak cipta &copy; {{ date('Y') }} raymaizing · Humora</p>
            </div>
        </div>
    </body>
</html>
