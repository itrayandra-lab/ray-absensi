<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Edit Log Absensi</h2>
            <p class="text-sm text-slate-500">Khusus super admin. Setiap perubahan dicatat beserta alasannya.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-5">
        @include('admin.partials.flash')

        <section class="card p-5">
            <div class="font-semibold text-slate-900">{{ $log->employee->name }}</div>
            <div class="font-mono text-xs text-slate-500">{{ $log->employee->employee_code }} · {{ $log->employee->company_name ?? '-' }}</div>
            <div class="mt-2 text-sm text-slate-600">
                Tanggal <span class="font-medium">{{ $log->work_date->translatedFormat('d F Y') }}</span>
                · Cabang <span class="font-medium">{{ $log->branch?->name ?? '-' }}</span>
            </div>
            @if ($log->edited_at)
                <div class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                    Terakhir diubah {{ $log->edited_at->translatedFormat('d M Y H:i') }} oleh {{ $log->editor?->name ?? 'admin' }}.
                    Alasan: {{ $log->edit_reason }}
                </div>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.logs.update', $log) }}" class="card space-y-5 p-5 sm:p-6">
            @csrf
            @method('PUT')
            {{-- Pertahankan filter daftar saat kembali --}}
            @foreach (request()->only(['from', 'to', 'branch_id', 'status', 'q']) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Jam masuk</label>
                    <input type="datetime-local" name="check_in_at" value="{{ old('check_in_at', $log->check_in_at?->format('Y-m-d\TH:i')) }}" class="input">
                    <x-input-error :messages="$errors->get('check_in_at')" class="mt-1.5" />
                </div>
                <div>
                    <label class="label">Jam pulang</label>
                    <input type="datetime-local" name="check_out_at" value="{{ old('check_out_at', $log->check_out_at?->format('Y-m-d\TH:i')) }}" class="input">
                    <x-input-error :messages="$errors->get('check_out_at')" class="mt-1.5" />
                </div>
                <div>
                    <label class="label">Status kehadiran</label>
                    <select name="status" class="input">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $log->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status persetujuan</label>
                    <select name="approval_status" class="input">
                        @foreach ($approvals as $value => $label)
                            <option value="{{ $value }}" @selected(old('approval_status', $log->approval_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Catatan persetujuan</label>
                <input name="approval_note" value="{{ old('approval_note', $log->approval_note) }}" class="input">
                <x-input-error :messages="$errors->get('approval_note')" class="mt-1.5" />
            </div>

            <div>
                <label class="label">Alasan perubahan <span class="text-rose-600">*</span></label>
                <textarea name="edit_reason" rows="2" required class="input" placeholder="Contoh: Koreksi karena mesin absen error">{{ old('edit_reason') }}</textarea>
                <x-input-error :messages="$errors->get('edit_reason')" class="mt-1.5" />
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary">Simpan perubahan</button>
                <a href="{{ route('admin.logs.index', request()->only(['from', 'to', 'branch_id', 'status', 'q'])) }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
