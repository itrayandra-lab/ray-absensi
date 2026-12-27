<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Tambah Absen</h2>
                <p class="text-sm text-slate-500">{{ $employee->name }} · <span class="font-mono">{{ $employee->employee_code }}</span></p>
            </div>
            <a href="{{ route('admin.reports.detail', ['employee' => $employee, 'month' => $month]) }}" class="btn-secondary">Kembali ke Detail</a>
        </div>
    </x-slot>

    <div class="space-y-5">
        @include('admin.partials.flash')

        <form method="POST" action="{{ route('admin.reports.attendance.store', $employee) }}" class="card space-y-5 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="work_date">Tanggal <span class="text-rose-600">*</span></label>
                    <input type="date" id="work_date" name="work_date" value="{{ old('work_date', $date->toDateString()) }}" max="{{ now()->toDateString() }}" required class="input">
                    <x-input-error :messages="$errors->get('work_date')" class="mt-1.5" />
                </div>
                <div></div>
                <div>
                    <label class="label">Jam masuk</label>
                    <x-time-input name="check_in" :value="old('check_in')" />
                    <x-input-error :messages="$errors->get('check_in')" class="mt-1.5" />
                </div>
                <div>
                    <label class="label">Jam pulang</label>
                    <x-time-input name="check_out" :value="old('check_out')" />
                    <x-input-error :messages="$errors->get('check_out')" class="mt-1.5" />
                    <p class="hint mt-1">Shift malam: jam pulang lebih kecil dari jam masuk akan disimpan sebagai hari berikutnya.</p>
                </div>
                <div>
                    <label class="label">Status kehadiran</label>
                    <select name="status" class="input">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $defaultStatus) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status persetujuan</label>
                    <select name="approval_status" class="input">
                        @foreach ($approvals as $value => $label)
                            <option value="{{ $value }}" @selected(old('approval_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Catatan persetujuan</label>
                <input name="approval_note" value="{{ old('approval_note') }}" class="input" placeholder="Opsional">
                <x-input-error :messages="$errors->get('approval_note')" class="mt-1.5" />
            </div>

            <div>
                <label class="label">Alasan penambahan <span class="text-rose-600">*</span></label>
                <textarea name="edit_reason" rows="2" required class="input" placeholder="Contoh: Karyawan lupa Work On, dibuktikan dari chat atasan">{{ old('edit_reason') }}</textarea>
                <x-input-error :messages="$errors->get('edit_reason')" class="mt-1.5" />
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary">Simpan absen</button>
                <a href="{{ route('admin.reports.detail', ['employee' => $employee, 'month' => $month]) }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
