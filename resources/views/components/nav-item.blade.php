@props(['href', 'icon', 'active' => false, 'badge' => 0])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class(['nav-item', 'nav-item-active' => $active]) }}>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
    <span class="flex-1">{{ $slot }}</span>
    @if ($badge > 0)
        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold leading-none text-white">{{ $badge > 99 ? '99+' : $badge }}</span>
    @endif
</a>
