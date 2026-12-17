<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => 'Direktori Kontak'])
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4">
        <form method="GET" action="{{ route('kontak.index') }}" class="flex gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama, email, atau telepon" class="block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <button type="submit" class="shrink-0 rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Cari</button>
        </form>

        <section class="-mx-4 divide-y divide-slate-100 bg-white sm:mx-0 sm:overflow-hidden sm:rounded-2xl sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
            @forelse ($employees as $employee)
                <div class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="font-semibold text-slate-900">{{ $employee->name }}</p>
                    <div class="flex flex-col text-sm text-slate-600 sm:items-end">
                        <span>{{ $employee->phone ?: '-' }}</span>
                        @if ($employee->email)
                            <a href="mailto:{{ $employee->email }}" class="break-all text-indigo-600 hover:underline">{{ $employee->email }}</a>
                        @else
                            <span>-</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">Tidak ada kontak yang cocok.</p>
            @endforelse
        </section>

        <div>{{ $employees->links() }}</div>
    </div>
</x-app-layout>
