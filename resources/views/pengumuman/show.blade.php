<x-app-layout>
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('home') }}#pengumuman" class="link text-sm">← Kembali ke Home</a>

        <article class="card space-y-4 p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Pengumuman</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ $announcement->title }}</h1>
                <p class="mt-1 text-xs text-slate-400">{{ $announcement->publish_at?->translatedFormat('d M Y H:i') }}</p>
            </div>

            <p class="whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $announcement->body }}</p>

            @if ($announcement->attachment_path)
                <a href="{{ asset('storage/'.$announcement->attachment_path) }}" target="_blank" class="btn-secondary btn-sm inline-flex">Lihat lampiran</a>
            @endif
        </article>
    </div>
</x-app-layout>
