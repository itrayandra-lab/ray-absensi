{{-- Grid menu aksi. Variabel: $groups (hasil App\Support\AppMenu::groups) --}}
@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white',
        'amber' => 'bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white',
        'emerald' => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white',
        'sky' => 'bg-sky-50 text-sky-600 group-hover:bg-sky-600 group-hover:text-white',
        'violet' => 'bg-violet-50 text-violet-600 group-hover:bg-violet-600 group-hover:text-white',
        'rose' => 'bg-rose-50 text-rose-600 group-hover:bg-rose-600 group-hover:text-white',
        'teal' => 'bg-teal-50 text-teal-600 group-hover:bg-teal-600 group-hover:text-white',
    ];
@endphp

@foreach ($groups as $label => $items)
    <section>
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $item)
                <a href="{{ str_starts_with($item['route'], 'http') ? $item['route'] : route($item['route']) }}" class="group card flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl transition {{ $tones[$item['color']] }}">
                        @if (str_ends_with($item['icon'], '.png'))
                            <img src="{{ asset($item['icon']) }}" alt="" class="h-6 w-6 rounded-md object-contain">
                        @else
                            <x-icon :name="$item['icon']" class="h-6 w-6" />
                        @endif
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900">{{ $item['title'] }}</span>
                        <span class="mt-0.5 block text-sm text-slate-500">{{ $item['desc'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endforeach
