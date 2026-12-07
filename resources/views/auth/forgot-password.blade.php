<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Lupa password? Masukkan ID karyawan Anda. Link untuk membuat password baru akan dikirim ke email yang terdaftar di akun Anda.
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="ID karyawan" />
            <x-text-input id="email" class="block mt-1 w-full" type="text" name="email" :value="old('email')" required autofocus placeholder="Contoh: 1234" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Kirim link reset password
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
