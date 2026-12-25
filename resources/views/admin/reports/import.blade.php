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
            <p class="text-sm text-slate-600"><a href="{{ route('admin.reports.import.template') }}" class="link">Download template</a> (susunan kolomnya sama dengan Export per karyawan; yang dibaca: Employee ID, Date, Schedule In, Check In, Check Out, Attendance Code). Upload export absensi Mekari (sheet "Export Attendance"). Data yang sudah terisi di Humora tidak diubah. Import hanya mengisi yang kosong: hari yang belum ada absensinya, serta jam masuk/pulang yang masih kosong. Anda akan melihat preview dulu sebelum data disimpan.</p>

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
