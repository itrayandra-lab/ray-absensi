<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Pengumuman</h2>
            <a href="{{ route('admin.announcements.create') }}" class="btn-primary btn-sm">Tambah pengumuman</a>
        </div>
    </x-slot>

    <div>
        <div class="space-y-6">
            @include('admin.partials.flash')

            <section class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Terbit</th>
                            <th>Berakhir</th>
                            <th>Dibuat oleh</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($announcements as $announcement)
                            @php $expired = $announcement->expires_at && $announcement->expires_at->isPast(); @endphp
                            <tr class="{{ $expired ? 'opacity-50' : '' }}">
                                <td>
                                    <a href="{{ route('admin.announcements.show', $announcement) }}" class="font-medium text-slate-900 hover:text-indigo-700">{{ $announcement->title }}</a>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($announcement->body, 200) }}</p>
                                    @if ($announcement->attachment_path)
                                        <a href="{{ asset('storage/'.$announcement->attachment_path) }}" target="_blank" class="link text-xs">Lihat lampiran</a>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ $announcement->publish_at?->translatedFormat('d M Y H:i') ?? '-' }}
                                    @if ($announcement->isScheduled())
                                        <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Terjadwal</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $announcement->expires_at?->translatedFormat('d M Y H:i') ?? 'Tidak ada' }}{{ $expired ? ' (sudah lewat)' : '' }}</td>
                                <td>{{ $announcement->creator?->name ?? '-' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('admin.announcements.edit', $announcement) }}" class="link mr-3">Ubah</a>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" class="inline" data-confirm="Hapus pengumuman ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus pengumuman" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-500">Belum ada pengumuman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
