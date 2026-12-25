<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="only light">
        <title>Akses ditolak · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <main class="flex min-h-screen items-center justify-center px-4">
            <div class="w-full max-w-sm space-y-4 text-center">
                <p class="text-sm font-semibold text-indigo-600">403</p>
                <h1 class="text-xl font-bold text-slate-900">Akses ditolak</h1>
                <p class="text-sm text-slate-500">Akun Anda tidak memiliki izin untuk membuka halaman ini. Jika ini keliru, hubungi HR.</p>
                <div class="flex flex-col gap-2 pt-2 sm:flex-row sm:justify-center">
                    <a href="javascript:history.back()" class="btn-secondary text-center">Kembali</a>
                    <a href="{{ auth()->check() ? route('home') : url('/') }}" class="btn-primary text-center">Ke Home</a>
                </div>
            </div>
        </main>
    </body>
</html>
