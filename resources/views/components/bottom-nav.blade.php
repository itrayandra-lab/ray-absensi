@php
    $navItems = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home', 'label' => 'Home'],
        ['route' => 'riwayat.index', 'match' => 'riwayat.*', 'icon' => 'clock', 'label' => 'Attendance'],
        ['route' => 'pengajuan.index', 'match' => 'pengajuan.*', 'icon' => 'clipboard', 'label' => 'Request'],
        ['route' => 'profile.edit', 'match' => 'profile.*', 'icon' => 'user', 'label' => 'Profile'],
    ];
@endphp

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Menu utama">
    <ul class="mx-auto grid max-w-md grid-cols-4">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <li>
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                    class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold {{ $active ? 'text-indigo-600' : 'text-slate-500' }}">
                    <span class="grid h-8 w-14 place-items-center rounded-full transition {{ $active ? 'bg-indigo-50' : '' }}">
                        <x-icon :name="$item['icon']" class="h-5 w-5" />
                    </span>
                    <span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
