@props(['value' => null])
{{-- Input jam 24 jam (JJ:MM), tampil 00:00 lalu diisi angka satu per satu; digit tidak valid ditolak. Tanpa AM/PM, tidak bergantung locale browser. --}}
<input type="text" inputmode="numeric" autocomplete="off" maxlength="5"
    pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Format 24 jam JJ:MM, contoh 08:30"
    {{ $attributes->merge(['class' => 'input']) }}
    x-data="{
        d: '{{ preg_replace('/\D/', '', (string) $value) }}'.slice(0, 4),
        show() { const p = this.d.padEnd(4, '0'); this.$el.value = p.slice(0, 2) + ':' + p.slice(2);
            const c = this.d.length + (this.d.length >= 2 ? 1 : 0); this.$el.setSelectionRange(c, c); this.$el.dispatchEvent(new Event('input')); },
        // digit ke-1 jam maks 2, ke-2 maks 3 jika diawali 2; digit ke-3 menit maks 5
        ok(c) { const n = this.d.length; return n < 4 && (n === 0 ? c <= 2 : n === 1 ? (this.d[0] < 2 || c <= 3) : n === 2 ? c <= 5 : true); }
    }"
    x-init="show()"
    @focus="setTimeout(() => show(), 0)" @click="show()"
    @beforeinput.prevent="
        if ($event.inputType.startsWith('delete')) d = d.slice(0, -1);
        else if (/^\d$/.test($event.data ?? '') && ok(+$event.data)) d += $event.data;
        show()">
