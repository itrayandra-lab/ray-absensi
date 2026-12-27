<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Import</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')
        @if ($errors->any())
            <div class="alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ route('admin.reports.import.preview') }}" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-6">
            @csrf
            <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                <p>Isi absensi dengan <a href="{{ route('admin.reports.import.template') }}" class="link font-medium">template ini</a>, lalu upload filenya.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Kolom bertanda <strong>*</strong> wajib diisi. Tanggal format <strong>YYYY-MM-DD</strong>, jam format <strong>HH:MM</strong>.</li>
                    <li>Header Bahasa Inggris (export Mekari/Talenta) juga diterima.</li>
                    <li>Hanya mengisi data yang masih kosong — data yang sudah ada tidak diubah.</li>
                    <li>Baris yang tidak valid ditandai di preview; baris lain tetap diproses.</li>
                </ul>
            </div>

            <div>
                <label class="label" for="file">File Excel</label>
                <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="input">
            </div>

            <div class="flex gap-3">
                <button class="btn-primary">Preview Data</button>
                <a href="{{ route('admin.reports.index') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
