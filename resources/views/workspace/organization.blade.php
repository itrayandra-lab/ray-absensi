<x-app-layout>
    <x-slot name="header">@include('workspace._header', ['title' => 'Organisasi'])</x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        <section class="card p-5 text-sm">
            <p class="text-xs uppercase tracking-wide text-slate-400">Jabatan saya</p>
            <p class="text-base font-semibold text-slate-900">{{ $position?->name ?? 'Belum diatur' }}</p>
        </section>
        <section class="card p-5 text-sm">
            <p class="text-xs uppercase tracking-wide text-slate-400">Atasan saya{{ $position?->parent ? ' · '.$position->parent->name : '' }}</p>
            <p class="font-medium text-slate-900">{{ $bosses->pluck('name')->join(', ') ?: '-' }}</p>
        </section>
        <section class="card divide-y divide-slate-100 text-sm">
            <p class="p-5 pb-3 text-xs uppercase tracking-wide text-slate-400">Bawahan saya</p>
            @forelse ($team as $person)
                <p class="px-5 py-3 font-medium text-slate-900">{{ $person->name }} <span class="font-normal text-slate-500">· {{ $person->position?->name }}</span></p>
            @empty
                <p class="px-5 pb-5 text-slate-500">Tidak ada bawahan.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
