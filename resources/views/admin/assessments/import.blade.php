<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Import Assessment</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')

        <form method="POST" action="{{ route('admin.assessments.import.preview') }}" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-6">
            @csrf

            <ol class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <li class="rounded-full bg-slate-100 px-3 py-1.5"><b class="text-slate-900">1.</b> <a href="{{ route('admin.assessments.import.template') }}" class="link">Download template</a></li>
                <li aria-hidden="true">→</li>
                <li class="rounded-full bg-slate-100 px-3 py-1.5"><b class="text-slate-900">2.</b> Isi file</li>
                <li aria-hidden="true">→</li>
                <li class="rounded-full bg-slate-100 px-3 py-1.5"><b class="text-slate-900">3.</b> Upload, cek preview</li>
                <li aria-hidden="true">→</li>
                <li class="rounded-full bg-slate-100 px-3 py-1.5"><b class="text-slate-900">4.</b> Centang, Import</li>
            </ol>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="file">File Excel</label>
                    <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="input">
                </div>
                <div>
                    <label class="label" for="title">Judul assessment</label>
                    <input id="title" name="title" value="{{ old('title', 'Profil Individu') }}" maxlength="255" class="input">
                </div>
            </div>

            <div class="flex gap-3">
                <button class="btn-primary">Preview Data</button>
                <a href="{{ route('admin.assessments.index') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
