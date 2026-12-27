<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Edit Absensi</h2>
                <p class="text-sm text-slate-500">{{ $employee->name }} · <span class="font-mono">{{ $employee->employee_code }}</span></p>
            </div>
            <a href="{{ route('admin.reports.detail', array_filter(['employee' => $employee, 'month' => $month, 'filter' => $filter !== 'semua' ? $filter : null])) }}" class="btn-secondary">Kembali ke Detail</a>
        </div>
    </x-slot>

    <div class="space-y-5">
        @include('admin.partials.flash')

        <section class="card p-5">
            <div class="text-sm text-slate-600">
                Tanggal <span class="font-medium">{{ $attendance->work_date->translatedFormat('d F Y') }}</span>
                · Cabang <span class="font-medium">{{ $attendance->branch?->name ?? '-' }}</span>
                · Jadwal <span class="font-medium">{{ $attendance->employee->workSchedule?->name ?? '-' }}</span>
            </div>
            @if ($attendance->edited_at)
                <div class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                    Terakhir diubah {{ $attendance->edited_at->translatedFormat('d M Y H:i') }} oleh {{ $attendance->editor?->name ?? 'admin' }}.
                    Alasan: {{ $attendance->edit_reason }}
                </div>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.reports.attendance.update', ['employee' => $employee, 'attendance' => $attendance]) }}" class="card space-y-5 p-5 sm:p-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="filter" value="{{ $filter }}">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Jam masuk</label>
                    <x-datetime-input name="check_in_at" :value="old('check_in_at', $attendance->check_in_at?->format('Y-m-d\TH:i'))" />
                    <x-input-error :messages="$errors->get('check_in_at')" class="mt-1.5" />
                </div>
                <div>
                    <label class="label">Jam pulang</label>
                    <x-datetime-input name="check_out_at" :value="old('check_out_at', $attendance->check_out_at?->format('Y-m-d\TH:i'))" />
                    <x-input-error :messages="$errors->get('check_out_at')" class="mt-1.5" />
                </div>
                <div>
                    <label class="label">Status kehadiran</label>
                    <select name="status" class="input">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $attendance->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status persetujuan</label>
                    <select name="approval_status" class="input">
                        @foreach ($approvals as $value => $label)
                            <option value="{{ $value }}" @selected(old('approval_status', $attendance->approval_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Catatan persetujuan</label>
                <input name="approval_note" value="{{ old('approval_note', $attendance->approval_note) }}" class="input">
                <x-input-error :messages="$errors->get('approval_note')" class="mt-1.5" />
            </div>

            <div>
                <label class="label">Alasan perubahan <span class="text-rose-600">*</span></label>
                <textarea name="edit_reason" rows="2" required class="input" placeholder="Contoh: Koreksi karena mesin absen error">{{ old('edit_reason') }}</textarea>
                <x-input-error :messages="$errors->get('edit_reason')" class="mt-1.5" />
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary">Simpan perubahan</button>
                <a href="{{ route('admin.reports.detail', array_filter(['employee' => $employee, 'month' => $month, 'filter' => $filter !== 'semua' ? $filter : null])) }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
