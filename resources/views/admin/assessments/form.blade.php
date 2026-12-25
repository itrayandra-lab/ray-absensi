<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $assessment->exists ? 'Edit Nilai Assessment' : 'Tambah Nilai Assessment' }}</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')

        <form method="POST" action="{{ $assessment->exists ? route('admin.assessments.update', $assessment) : route('admin.assessments.store') }}"
            class="card space-y-5 p-5 sm:p-6">
            @csrf
            @if ($assessment->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="employee_id">Karyawan</label>
                    <select id="employee_id" name="employee_id" required class="input">
                        <option value="">— Pilih karyawan —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) old('employee_id', $assessment->employee_id) === (string) $employee->id)>
                                {{ $employee->name }}@if ($employee->employee_code) ({{ $employee->employee_code }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="title">Judul assessment</label>
                    <input id="title" name="title" value="{{ old('title', $assessment->title) }}" required maxlength="255" class="input" placeholder="Contoh: Penilaian kinerja Q1 2026">
                </div>
                <div>
                    <label class="label" for="score">Nilai (opsional)</label>
                    <input id="score" name="score" type="number" step="0.01" min="0" max="9999.99" value="{{ old('score', $assessment->score) }}" class="input" placeholder="Kosongkan jika belum ada nilai">
                </div>
                <div>
                    <label class="label" for="assessed_at">Tanggal assessment</label>
                    <input id="assessed_at" name="assessed_at" type="date" value="{{ old('assessed_at', $assessment->assessed_at?->toDateString()) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="link">Link</label>
                    <input id="link" name="link" type="url" value="{{ old('link', $assessment->link) }}" maxlength="2048" class="input" placeholder="https://…">
                    <p class="hint mt-1">Satu karyawan boleh punya banyak assessment — tambah baris baru untuk link/nilai berikutnya.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="notes">Catatan</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="input">{{ old('notes', $assessment->notes) }}</textarea>
                </div>
            </div>

            <div class="flex gap-3">
                <button class="btn-primary">Simpan</button>
                <a href="{{ route('admin.assessments.index') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
