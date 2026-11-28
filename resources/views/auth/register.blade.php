<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat akun karyawan</h1>
        <p class="mt-1 text-sm text-slate-500">Pilih nama Anda dari daftar, lalu buat email dan password untuk login.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" x-data="{ show: false }">
        @csrf

        <div>
            <x-input-label for="employee_id" value="Nama karyawan" />
            <select id="employee_id" name="employee_id" required class="input !py-3">
                <option value="">— pilih nama Anda —</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>
                        {{ $employee->name }} · {{ $employee->employee_code }}{{ $employee->company ? ' · '.$employee->company->nama : '' }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Hanya karyawan yang sudah didaftarkan HR dan belum punya akun.</p>
            <x-input-error :messages="$errors->get('employee_id')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" value="Email login" />
            <x-text-input id="email" class="!py-3" type="email" name="email" :value="old('email')" required autocomplete="email" placeholder="nama@perusahaan.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <div class="relative">
                <x-text-input id="password" class="!py-3 !pr-20" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-indigo-600" x-text="show ? 'Sembunyi' : 'Lihat'">Lihat</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi password" />
            <x-text-input id="password_confirmation" class="!py-3" x-bind:type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="w-full !py-3 !text-base">Daftar</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a>
    </p>
</x-guest-layout>
