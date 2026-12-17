<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => 'Setting Akun'])
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-5">
        <section class="-mx-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </section>

        <section class="-mx-4 border-t-8 border-slate-100 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:border-t-0 sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl space-y-3">
                <h2 class="text-lg font-medium text-gray-900">Lupa password?</h2>
                <p class="text-sm text-slate-600">
                    Kirim link reset password ke email akun Anda{{ auth()->user()->email ? ' ('.auth()->user()->email.')' : '' }}. Buka link di email tersebut untuk membuat password baru.
                </p>

                @if (session('status'))
                    <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{{ session('error') }}</p>
                @endif

                <form method="POST" action="{{ route('profile.password-reset') }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Kirim link reset password</button>
                </form>
            </div>
        </section>

        <section class="-mx-4 border-t-8 border-slate-100 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:border-t-0 sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </section>
    </div>
</x-app-layout>
