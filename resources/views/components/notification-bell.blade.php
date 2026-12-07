@php
    $bellUser = auth()->user();
    $bellCount = $bellUser ? $bellUser->unreadNotifications()->count() : 0;
    $bellItems = $bellCount > 0 ? $bellUser->unreadNotifications()->latest()->limit(8)->get() : collect();
@endphp

{{-- Ikon notifikasi di pojok kanan atas: jumlah belum dibaca dan daftar singkatnya --}}
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" aria-label="Notifikasi" :aria-expanded="open.toString()"
        class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($bellCount > 0)
            <span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white">
                {{ $bellCount > 9 ? '9+' : $bellCount }}
            </span>
        @endif
    </button>

    <div x-show="open" x-transition.opacity x-cloak style="display: none;"
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900">Notifikasi</div>
        <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($bellItems as $item)
                <form method="POST" action="{{ route('notifikasi.read', $item->id) }}">
                    @csrf
                    <button type="submit" class="block w-full px-4 py-3 text-left transition hover:bg-slate-50">
                        <p class="text-sm font-semibold text-slate-900">{{ $item->data['title'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $item->data['body'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $item->created_at->diffForHumans() }}</p>
                    </button>
                </form>
            @empty
                <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada notifikasi. Anda sudah membaca semua notifikasi.</p>
            @endforelse
        </div>
    </div>
</div>
