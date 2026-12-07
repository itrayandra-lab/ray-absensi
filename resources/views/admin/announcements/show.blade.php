<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Detail pengumuman</h2>
                <p class="text-sm text-slate-500">Isi lengkap pengumuman dan statusnya.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.announcements.index') }}" class="btn-secondary btn-sm">Kembali</a>
                <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn-primary btn-sm">Ubah</a>
            </div>
        </div>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @include('admin.partials.flash')

            @php
                $status = match (true) {
                    $announcement->isScheduled() => ['Terjadwal', 'bg-amber-50 text-amber-700'],
                    $announcement->expires_at && $announcement->expires_at->isPast() => ['Berakhir', 'bg-slate-100 text-slate-600'],
                    default => ['Tayang', 'bg-emerald-50 text-emerald-700'],
                };
            @endphp

            <article class="card space-y-5 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h3 class="text-xl font-semibold text-slate-900">{{ $announcement->title }}</h3>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $status[1] }}">{{ $status[0] }}</span>
                </div>

                <p class="whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $announcement->body }}</p>

                @if ($announcement->attachment_path)
                    <a href="{{ asset('storage/'.$announcement->attachment_path) }}" target="_blank" class="btn-secondary btn-sm inline-flex">Lihat lampiran</a>
                @endif

                <dl class="grid gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Terbit</dt>
                        <dd class="font-medium text-slate-900">{{ $announcement->publish_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Tampil sampai</dt>
                        <dd class="font-medium text-slate-900">{{ $announcement->expires_at?->translatedFormat('d M Y H:i') ?? 'Tidak ada batas' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Notifikasi push</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $announcement->pushed_at ? 'Terkirim '.$announcement->pushed_at->translatedFormat('d M Y H:i') : 'Belum terkirim' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Dibuat oleh</dt>
                        <dd class="font-medium text-slate-900">{{ $announcement->creator?->name ?? '-' }}</dd>
                    </div>
                </dl>
            </article>
        </div>
    </div>
</x-app-layout>
