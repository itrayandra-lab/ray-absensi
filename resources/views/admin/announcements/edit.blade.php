<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Ubah pengumuman</h2>
                <p class="text-sm text-slate-500">Mengubah jadwal terbit akan memindahkan notifikasi push, selama belum terkirim.</p>
            </div>
            <a href="{{ route('admin.announcements.show', $announcement) }}" class="btn-secondary btn-sm">Kembali</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @include('admin.partials.flash')
            @include('admin.announcements._form', [
                'announcement' => $announcement,
                'action' => route('admin.announcements.update', $announcement),
                'method' => 'PUT',
            ])
        </div>
    </div>
</x-app-layout>
