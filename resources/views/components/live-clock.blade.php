{{-- Jam live di bar atas, di sebelah ikon notifikasi --}}
<div x-data="{ now: new Date(), init() { setInterval(() => this.now = new Date(), 1000) } }"
    class="font-mono text-sm font-bold tabular-nums text-slate-700"
    x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':')">{{ now()->format('H:i:s') }}</div>
