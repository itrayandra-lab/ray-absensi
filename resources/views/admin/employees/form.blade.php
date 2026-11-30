<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $employee->exists ? 'Edit Karyawan' : 'Tambah Karyawan' }}</h2>
    </x-slot>

    <div>
        <div class="max-w-3xl">
            @include('admin.partials.flash')

            <form method="POST" action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}"
                class="card space-y-6 p-5 sm:p-6">
                @csrf
                @if ($employee->exists) @method('PUT') @endif

                {{-- Identitas --}}
                <section class="space-y-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Identitas</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">ID karyawan</label>
                            <input name="employee_code" value="{{ old('employee_code', $employee->employee_code) }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Nama lengkap</label>
                            <input name="name" value="{{ old('name', $employee->name) }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Perusahaan</label>
                            <select name="company_id" required class="input">
                                <option value="">— pilih —</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}" @selected(old('company_id', $employee->company_id) == $company->id)>{{ $company->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Divisi</label>
                            <select name="division_id" class="input">
                                <option value="">— tidak ada —</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}" @selected(old('division_id', $employee->division_id) == $division->id)>{{ $division->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Email kontak</label>
                            <input type="email" name="email" value="{{ old('email', $employee->email) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Telepon</label>
                            <input name="phone" value="{{ old('phone', $employee->phone) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Status</label>
                            <select name="status" required class="input">
                                @foreach (['Active' => 'Aktif', 'Resigned' => 'Resign', 'Terminated' => 'Diberhentikan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $employee->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Tanggal masuk</label>
                            <input type="date" name="join_date" value="{{ old('join_date', $employee->join_date?->format('Y-m-d')) }}" class="input">
                        </div>
                    </div>
                </section>

                {{-- Pengaturan absensi --}}
                <section class="space-y-4 border-t border-slate-100 pt-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Absensi</h3>
                    <div class="rounded-2xl bg-slate-50 p-4 text-sm">
                        <p class="font-medium text-slate-800">Cabang absen mengikuti perusahaan</p>
                        <p class="mt-1 text-slate-500">Karyawan otomatis boleh absen di setiap cabang yang menerima perusahaannya. Tidak perlu diatur satu per satu.</p>
                        @php $companyBranches = $employee->exists ? $employee->companyBranches() : collect(); @endphp
                        <p class="mt-2 text-slate-700">
                            @if ($companyBranches->isNotEmpty())
                                <span class="font-semibold">Cabang:</span> {{ $companyBranches->pluck('name')->implode(', ') }}
                            @elseif ($employee->exists)
                                <span class="text-amber-700">Belum ada cabang yang menerima perusahaan ini. Atur di menu Cabang & Radius.</span>
                            @else
                                <span class="text-slate-500">Pilih perusahaan dulu. Cabang akan muncul otomatis setelah disimpan.</span>
                            @endif
                        </p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Template jam kerja</label>
                            <select name="work_schedule_id" class="input">
                                <option value="">— belum diatur —</option>
                                @foreach ($schedules as $schedule)
                                    <option value="{{ $schedule->id }}" @selected(old('work_schedule_id', $employee->work_schedule_id) == $schedule->id)>
                                        {{ $schedule->name }} ({{ $schedule->summary() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Jabatan</label>
                            <select name="position_id" class="input">
                                <option value="">— tidak ada —</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}" @selected(old('position_id', $employee->position_id) == $position->id)>{{ $position->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                {{-- Akun login --}}
                <section class="space-y-4 border-t border-slate-100 pt-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Akun login</h3>
                    @if ($employee->user_id)
                        <p class="text-sm text-slate-600">Akun login: <span class="font-medium">{{ $employee->user->email }}</span></p>
                    @else
                        <p class="hint">Opsional. Isi jika karyawan akan absen sendiri lewat browser.</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">Email login</label>
                                <input type="email" name="login_email" value="{{ old('login_email') }}" class="input">
                            </div>
                            <div>
                                <label class="label">Password awal</label>
                                <input type="password" name="password" minlength="8" class="input">
                            </div>
                        </div>
                    @endif
                </section>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.employees.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
