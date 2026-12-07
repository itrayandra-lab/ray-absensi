{{-- Form pengumuman untuk tambah dan edit. $announcement null saat tambah. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card space-y-4 p-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <div>
        <label class="label">Judul</label>
        <input name="title" value="{{ old('title', $announcement?->title) }}" required maxlength="150" class="input" placeholder="Contoh: Jadwal libur akhir tahun">
    </div>
    <div>
        <label class="label">Isi pengumuman</label>
        <textarea name="body" required maxlength="2000" rows="5" class="input">{{ old('body', $announcement?->body) }}</textarea>
    </div>
    <div>
        <label class="label">Lampiran (opsional)</label>
        @if ($announcement?->attachment_path)
            <p class="mb-2 text-sm text-slate-600">Lampiran saat ini:
                <a href="{{ asset('storage/'.$announcement->attachment_path) }}" target="_blank" class="link">Lihat lampiran</a>
            </p>
            <label class="mb-2 flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remove_attachment" value="1" class="rounded border-slate-300">
                Hapus lampiran ini
            </label>
        @endif
        <x-file-picker name="attachment" accept=".jpg,.jpeg,.png,.pdf" hint="Belum ada file baru (JPG, PNG, atau PDF, maks. 5 MB)" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label">Terbitkan pada (opsional)</label>
            <input type="datetime-local" name="publish_at" value="{{ old('publish_at', $announcement?->publish_at?->format('Y-m-d\TH:i')) }}" class="input">
            <p class="mt-1 text-xs text-slate-500">Kosongkan untuk langsung terbit. Notifikasi dikirim pada waktu ini.</p>
        </div>
        <div>
            <label class="label">Tampil sampai (opsional)</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $announcement?->expires_at?->format('Y-m-d\TH:i')) }}" class="input">
            <p class="mt-1 text-xs text-slate-500">Kosongkan jika pengumuman tampil terus sampai dihapus.</p>
        </div>
    </div>
    <div class="flex justify-end gap-2">
        <a href="{{ $announcement ? route('admin.announcements.show', $announcement) : route('admin.announcements.index') }}" class="btn-secondary">Batal</a>
        <button class="btn-primary">{{ $announcement ? 'Simpan perubahan' : 'Terbitkan' }}</button>
    </div>
</form>
