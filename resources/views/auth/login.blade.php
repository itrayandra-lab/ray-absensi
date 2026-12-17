<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Selamat datang!</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk dengan akun SSO Raycorp Anda untuk mengakses Humora.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (config('services.ssoraycorp.client_id'))
        <a href="{{ route('sso.redirect') }}" class="btn-primary w-full !py-3 !text-base">Masuk dengan SSO Raycorp</a>
    @else
        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Login SSO belum dikonfigurasi. Hubungi admin sistem.</p>
    @endif

    <p class="mt-6 text-center text-sm text-slate-500">Belum punya akun? Hubungi HR untuk didaftarkan.</p>
    <p class="mt-3 text-center text-xs text-slate-400">Butuh bantuan? Hubungi HR atau Admin.</p>
</x-guest-layout>
