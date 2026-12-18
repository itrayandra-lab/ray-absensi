<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.employees.index') }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Kembali ke daftar karyawan">
                    <x-icon name="arrow" class="h-5 w-5 rotate-180" />
                </a>
                <div>
                    <h2 class="page-title">{{ $employee->name }}</h2>
                    <p class="font-mono text-xs text-slate-500">ID {{ $employee->employee_code }}</p>
                </div>
            </div>
            <a href="{{ route('admin.employees.edit', $employee) }}" class="btn-primary">Edit data</a>
        </div>
    </x-slot>

    @php
        $section = fn (string $title, array $rows) => compact('title', 'rows');
        $show = fn ($v) => filled($v) ? $v : '-';
        $date = fn ($d) => $d?->translatedFormat('d F Y') ?? '-';
        $sensitiveNote = 'Disembunyikan. Butuh izin "Lihat dan ubah data sensitif karyawan".';

        $sections = [
            $section('Data Diri', [
                ['Jenis kelamin', $show($employee->gender)],
                ['Tanggal lahir', $date($employee->birth_date)],
                ['Tempat lahir', $show($employee->place_of_birth)],
                ['Agama', $show($employee->religion)],
                ['Email kontak', $show($employee->email)],
                ['Telepon', $show($employee->phone)],
                ['Telepon tambahan', $show($employee->additional_phone)],
                ['Alamat KTP', $show($employee->citizen_address)],
                ['Alamat domisili', $show($employee->residential_address)],
                ['Kode pos', $show($employee->postal_code)],
            ]),
            $section('Identitas & Rekening', $canSensitive ? [
                ['NIK', $show($employee->nik)],
                ['NPWP', $show($employee->npwp)],
                ['Nama bank', $show($employee->bank_name)],
                ['Nomor rekening', $show($employee->bank_account)],
                ['Pemilik rekening', $show($employee->bank_account_holder)],
                ['No. BPJS Ketenagakerjaan', $show($employee->bpjs_ketenagakerjaan)],
                ['Tanggal BPJS Ketenagakerjaan', $date($employee->bpjs_ketenagakerjaan_date)],
                ['No. BPJS Kesehatan', $show($employee->bpjs_kesehatan)],
                ['Tanggal BPJS Kesehatan', $date($employee->bpjs_kesehatan_date)],
            ] : [['Status', $sensitiveNote]]),
            $section('Kepegawaian', array_merge([
                ['Status', __('humora.status.employee.'.$employee->status)],
                ['Perusahaan', $show($employee->company?->nama)],
                ['Divisi', $show($employee->division?->name)],
                ['Jabatan', $show($employee->position?->name)],
                ['Tanggal masuk', $date($employee->join_date)],
            ], $canContract ? [['Akhir kontrak', $date($employee->contract_end_date)]] : [])),
            $section('Absensi', [
                ['Cabang absen utama', $show($employee->branch?->name)],
                ['Cabang absen tambahan', $branches->where('id', '!=', $employee->branch_id)->pluck('name')->implode(', ') ?: '-'],
                ['Bebas lokasi', $employee->bebas_lokasi ? 'Ya' : 'Tidak'],
                ['Jam kerja', $show($employee->workSchedule?->name)],
            ]),
            $section('Akun Login', [
                ['Email login', $show($employee->user?->email)],
                ['Status akun', $employee->user ? 'Terhubung' : 'Belum punya akun'],
            ]),
        ];
    @endphp

    <div class="mx-auto max-w-4xl space-y-4">
        @foreach ($sections as $item)
            <section class="card p-5">
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $item['title'] }}</h3>
                <dl class="grid gap-3 sm:grid-cols-2">
                    @foreach ($item['rows'] as [$label, $value])
                        <div class="rounded-xl bg-slate-50 p-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-sm font-medium text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
</x-app-layout>
