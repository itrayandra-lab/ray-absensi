@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-white'])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48' => 'w-48',
    default => $width,
};
@endphp

<div class="relative" x-data="{ open: false, st: '',
    toggle() { this.open = ! this.open; if (this.open) this.$nextTick(() => this.place()); },
    place() { {{-- fixed supaya tidak terpotong overflow tabel; muncul di atas jika ruang bawah kurang --}}
        const t = this.$refs.t.getBoundingClientRect(), m = this.$refs.m.offsetHeight, w = this.$refs.m.offsetWidth;
        const up = innerHeight - t.bottom < m + 16 && t.top > m + 16;
        const left = Math.max(8, Math.min(innerWidth - w - 8, {{ $align === 'left' ? 't.left' : 't.right - w' }}));
        this.st = `left:${left}px;top:${up ? t.top - m - 8 : t.bottom + 8}px`;
    } }" @resize.window="open && place()" @scroll.window="open = false" @click.outside="open = false" @close.stop="open = false">
    <div x-ref="t" @click="toggle()">
        {{ $trigger }}
    </div>

    <div x-show="open" x-ref="m" :style="st"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="fixed z-50 {{ $width }} rounded-md shadow-lg"
            style="display: none;"
            @click="open = false">
        <div class="rounded-md ring-1 ring-black ring-opacity-5 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
