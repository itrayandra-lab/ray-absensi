<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Tambah pengumuman</h2>
                <p class="text-sm text-slate-500">Pengumuman tampil di Home dan dikirim sebagai notifikasi ke perangkat karyawan.</p>
            </div>
            <a href="{{ route('admin.announcements.index') }}" class="btn-secondary btn-sm">Kembali</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @include('admin.partials.flash')
            @include('admin.announcements._form', [
                'announcement' => null,
                'action' => route('admin.announcements.store'),
                'method' => 'POST',
            ])
        </div>
    </div>
</x-app-layout>
