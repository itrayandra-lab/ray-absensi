<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => 'Keamanan akun'])
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-5">
        <section class="-mx-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </section>

        <section class="-mx-4 border-t-8 border-slate-100 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:border-t-0 sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </section>
    </div>
</x-app-layout>
