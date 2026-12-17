{{-- Kartu daftar karyawan yang bisa dilipat. Variabel: $title, $count, $people (name, company, status), $badges, $empty.
     $initials berasal dari halaman induk. --}}
<section class="card overflow-hidden" x-data="{ open: true }">
    <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-3 px-4 py-4 text-left">
        <span class="font-semibold text-slate-900">{{ $title }} <span class="font-normal text-slate-500">({{ $count }})</span></span>
        <x-icon name="chevron" class="h-5 w-5 shrink-0 text-slate-400 transition" x-bind:class="open ? 'rotate-180' : ''" />
    </button>

    <ul x-show="open" x-cloak class="divide-y divide-slate-100 border-t border-slate-100">
        @forelse ($people as $person)
            @php [$label, $tone] = $badges[$person['status']] ?? ['', 'bg-slate-100 text-slate-500']; @endphp
            <li class="flex items-center gap-3 px-4 py-3">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ $initials($person['name']) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold uppercase text-slate-900">{{ $person['name'] }}</span>
                    <span class="block truncate text-sm text-slate-500">{{ $person['company'] ?? '–' }}</span>
                </span>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">{{ $label }}</span>
            </li>
        @empty
            <li class="px-4 py-3 text-sm text-slate-500">{{ $empty }}</li>
        @endforelse
    </ul>
</section>
