<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Pengajuan Saya</h2>
    </x-slot>

    @php
        $statusLabel = ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $statusTone = ['pending' => 'text-amber-700 bg-amber-50', 'approved' => 'text-emerald-700 bg-emerald-50', 'rejected' => 'text-rose-700 bg-rose-50'];
    @endphp

    <div>
        <div class="max-w-3xl space-y-5" x-data="{ jenis: '{{ in_array(request('jenis'), ['koreksi', 'dinas', 'cuti', 'lembur']) ? request('jenis') : 'koreksi' }}' }"
            x-effect="history.replaceState(null, '', '?jenis=' + jenis)">
            @include('admin.partials.flash')

            {{-- Pilih jenis pengajuan dulu --}}
            <div class="sticky top-14 z-10 -mx-4 bg-slate-50/90 px-4 py-2 backdrop-blur sm:static sm:mx-0 sm:p-0 lg:top-0">
                <div class="grid grid-cols-4 gap-1 rounded-2xl bg-slate-200/70 p-1" role="tablist">
                    @foreach (['koreksi' => ['Pengajuan Absen', 'pencil'], 'dinas' => ['Dinas', 'pin'], 'cuti' => ['Izin & Cuti', 'calendar'], 'lembur' => ['Lembur', 'clock']] as $key => [$label, $icon])
                        <button type="button" role="tab" @click="jenis = '{{ $key }}'"
                            :class="jenis === '{{ $key }}' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'"
                            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2 text-xs font-semibold transition sm:flex-row sm:justify-center sm:gap-2 sm:text-sm">
                            <x-icon name="{{ $icon }}" class="h-5 w-5" /> {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Koreksi Absensi --}}
            <section class="space-y-4" x-show="jenis === 'koreksi'" x-cloak>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Pengajuan Absen</h3>
                    <p class="hint">Untuk absen yang lupa atau terlewat. Bisa diajukan dari {{ now()->subMonths(config("attendance.submission_back_months"))->translatedFormat("d M Y") }} sampai hari ini.</p>
                </div>

                <form method="POST" action="{{ route('pengajuan.correction') }}" enctype="multipart/form-data" class="card space-y-4 p-4 sm:p-5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3" x-data="{ t: '{{ old('type', $prefill['tipe'] ?? 'both') }}' }">
                        <div class="col-span-2 sm:col-span-1">
                            <label class="label">Tanggal</label>
                            <input type="date" name="work_date" value="{{ old('work_date', $prefill['tanggal'] ?? '') }}" required class="input"
                                min="{{ $minDate }}" max="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-span-2">
                            <label class="label">Absen yang diajukan</label>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach (['check_in' => 'Masuk', 'check_out' => 'Pulang', 'both' => 'Keduanya'] as $value => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="type" value="{{ $value }}" x-model="t" required class="peer sr-only">
                                        <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-sm font-semibold text-slate-600 transition peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/40">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div x-show="t !== 'check_out'">
                            <label class="label">Jam masuk</label>
                            <input type="time" name="claimed_check_in" value="{{ old('claimed_check_in') }}" class="input" :required="t !== 'check_out'" :disabled="t === 'check_out'">
                        </div>
                        <div x-show="t !== 'check_in'">
                            <label class="label">Jam pulang</label>
                            <input type="time" name="claimed_check_out" value="{{ old('claimed_check_out') }}" class="input" :required="t !== 'check_in'" :disabled="t === 'check_in'">
                        </div>
                    </div>
                    <div>
                        <label class="label">Alasan</label>
                        <textarea name="reason" rows="2" required class="input">{{ old('reason') }}</textarea>
                    </div>
                    <div>
                        <label class="label">Lampiran (opsional)</label>
                        <x-file-picker name="attachment" accept=".jpg,.jpeg,.png,.pdf" hint="Belum ada file (JPG, PNG, atau PDF)" />
                    </div>
                    <button class="btn-primary w-full sm:w-auto">Kirim pengajuan absen</button>
                </form>

                @include('pengajuan.partials.history', ['rows' => $corrections, 'title' => 'Riwayat pengajuan absen', 'labelFn' => fn ($r) => $r->work_date->translatedFormat('d M Y').' · '.$r->reason, 'statusLabel' => $statusLabel, 'statusTone' => $statusTone, 'note' => 'reviewed_note'])
            </section>

            {{-- Dinas --}}
            <section class="space-y-4" x-show="jenis === 'dinas'" x-cloak>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Dinas luar kota</h3>
                    <p class="hint">Selama dinas disetujui, absen tidak dibatasi radius lokasi.</p>
                </div>

                <form method="POST" action="{{ route('pengajuan.trip') }}" class="card space-y-4 p-4 sm:p-5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Mulai</label>
                            <input type="date" name="start_date" value="{{ old('start_date') }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Selesai</label>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" required class="input">
                        </div>
                        <div class="col-span-2">
                            <label class="label">Tujuan (kota)</label>
                            <input name="destination" value="{{ old('destination') }}" required class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Keperluan</label>
                        <textarea name="reason" rows="2" class="input">{{ old('reason') }}</textarea>
                    </div>
                    <button class="btn-primary w-full sm:w-auto">Ajukan dinas</button>
                </form>

                @include('pengajuan.partials.history', ['rows' => $trips, 'title' => 'Riwayat dinas', 'labelFn' => fn ($r) => $r->start_date->translatedFormat('d M').' – '.$r->end_date->translatedFormat('d M Y').' · '.$r->destination, 'statusLabel' => $statusLabel, 'statusTone' => $statusTone, 'note' => 'reviewed_note'])
            </section>

            {{-- Izin & Cuti --}}
            <section class="space-y-4" x-show="jenis === 'cuti'" x-cloak>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Izin & Cuti</h3>
                    <p class="text-sm text-slate-600">
                        Sisa cuti tahun {{ now()->year }}:
                        <span class="font-semibold {{ $leaveRemaining <= 2 ? 'text-rose-600' : 'text-slate-900' }}">{{ $leaveRemaining }}</span>
                        dari {{ $leaveQuota }} hari kerja. Izin dan sakit tidak mengurangi saldo.
                    </p>
                </div>

                <form method="POST" action="{{ route('pengajuan.leave') }}" enctype="multipart/form-data" class="card space-y-4 p-4 sm:p-5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="label">Jenis</label>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($leaveTypes as $value => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="type" value="{{ $value }}" @checked(old('type') === $value) required class="peer sr-only">
                                        <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-sm font-semibold text-slate-600 transition peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/40">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="label">Mulai</label>
                            <input type="date" name="start_date" value="{{ old('start_date') }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Selesai</label>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" required class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Keterangan</label>
                        <textarea name="reason" rows="2" class="input">{{ old('reason') }}</textarea>
                    </div>
                    <div>
                        <label class="label">Surat dokter atau lampiran (opsional)</label>
                        <x-file-picker name="attachment" accept=".jpg,.jpeg,.png,.pdf" hint="Belum ada file (JPG, PNG, atau PDF)" />
                    </div>
                    <button class="btn-primary w-full sm:w-auto">Ajukan</button>
                </form>

                @include('pengajuan.partials.history', ['rows' => $leaves, 'title' => 'Riwayat izin, cuti, dan sakit', 'labelFn' => fn ($r) => ($leaveTypes[$r->type] ?? $r->type).' · '.$r->start_date->translatedFormat('d M').' – '.$r->end_date->translatedFormat('d M Y'), 'statusLabel' => $statusLabel, 'statusTone' => $statusTone, 'note' => 'reviewed_note'])
            </section>

            {{-- Lembur --}}
            <section class="space-y-4" x-show="jenis === 'lembur'" x-cloak>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Lembur</h3>
                    <p class="text-sm text-slate-500">Lembur yang disetujui masuk ke rekap bulanan.</p>
                </div>

                <form method="POST" action="{{ route('pengajuan.overtime') }}" class="card space-y-4 p-4 sm:p-5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2 sm:col-span-1">
                            <label class="label">Tanggal</label>
                            <input type="date" name="work_date" value="{{ old('work_date') }}" required class="input" max="{{ now()->toDateString() }}">
                        </div>
                        <div>
                            <label class="label">Jam mulai</label>
                            <input type="time" name="start_time" value="{{ old('start_time') }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Jam selesai</label>
                            <input type="time" name="end_time" value="{{ old('end_time') }}" required class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Pekerjaan yang dikerjakan</label>
                        <textarea name="reason" rows="2" required class="input">{{ old('reason') }}</textarea>
                    </div>
                    <button class="btn-primary w-full sm:w-auto">Ajukan lembur</button>
                </form>

                @include('pengajuan.partials.history', ['rows' => $overtimes, 'title' => 'Riwayat lembur', 'labelFn' => fn ($r) => $r->work_date->translatedFormat('d M Y').' · '.substr($r->start_time, 0, 5).'–'.substr($r->end_time, 0, 5).' ('.rtrim(rtrim(number_format((float) $r->hours, 2), '0'), '.').' jam) · '.$r->reason, 'statusLabel' => $statusLabel, 'statusTone' => $statusTone, 'note' => 'reviewed_note'])
            </section>
        </div>
    </div>
</x-app-layout>
