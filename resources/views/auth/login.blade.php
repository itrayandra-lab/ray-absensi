<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Selamat datang!</h1>
        <p class="mt-1 text-sm text-slate-500">Login untuk mengakses akun Humora Anda.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- busy: cegah klik ganda. Submit kedua diblokir, dan tombol loading sampai halaman berpindah. --}}
    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ show: false, busy: false }"
        @submit="if (busy) { $event.preventDefault(); return; } busy = true" @pageshow.window="busy = false">
        @csrf

        <div>
            <x-input-label for="login" value="ID karyawan atau email" />
            <x-text-input id="login" class="!py-3" type="text" name="login" :value="old('login')" required autofocus autocomplete="username" placeholder="Masukkan ID karyawan atau email Anda" />
            <x-input-error :messages="$errors->get('login')" class="mt-1.5" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="link text-xs" href="{{ route('password.request') }}">Lupa password?</a>
                @endif
            </div>
            <div class="relative">
                <x-text-input id="password" class="!py-3 !pr-20" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password Anda" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-indigo-600" x-text="show ? 'Sembunyi' : 'Lihat'">Lihat</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" name="remember">
            <span class="text-sm text-slate-600">Ingat saya</span>
        </label>

        <x-primary-button class="w-full !py-3 !text-base" x-bind:disabled="busy">
            <span x-show="!busy">Masuk</span>
            <span x-show="busy" class="inline-flex items-center gap-2" style="display: none;">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                Memproses…
            </span>
        </x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun? <a class="link" href="{{ route('register') }}">Daftar sebagai karyawan</a>
        </p>
    @endif

    <p class="mt-3 text-center text-xs text-slate-400">Butuh bantuan? Hubungi HR atau Admin.</p>
</x-guest-layout>
