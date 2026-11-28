<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => 'Ubah profil'])
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-5">
        <section class="-mx-4 space-y-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Informasi akun</h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($accountRows as [$label, $value])
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="-mx-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </section>
    </div>
</x-app-layout>
