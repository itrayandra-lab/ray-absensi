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
                    @php $selectedBranches = array_map('intval', old('branch_ids', $employee->exists ? $employee->permittedBranches()->pluck('branches.id')->all() : [])); @endphp
                    <div x-data="{ bebas: {{ old('bebas_lokasi', $employee->bebas_lokasi) ? 'true' : 'false' }} }" class="space-y-4">
                        <div>
                            <label class="label">Cabang utama</label>
                            <p class="hint mb-2">Dipakai untuk hari libur dan rekap karyawan.</p>
                            <select name="branch_id" required class="input">
                                <option value="">— pilih —</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('branch_id', $employee->branch_id) == $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="inline-flex cursor-pointer items-start gap-2">
                            <input type="checkbox" name="bebas_lokasi" @change="bebas = $event.target.checked" @checked(old('bebas_lokasi', $employee->bebas_lokasi)) class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="text-sm font-medium text-slate-800">Bebas lokasi (mobile)</span>
                                <span class="hint block">Karyawan bisa absen dari mana saja tanpa cek radius. Daftar cabang tambahan tidak dipakai.</span>
                            </span>
                        </label>

                        <div x-show="!bebas" x-cloak>
                            <label class="label">Cabang tambahan tempat boleh absen</label>
                            <p class="hint mb-2">Opsional. Selain cabang utama, karyawan boleh absen di cabang yang dicentang di sini.</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($branches as $branch)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                        <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array($branch->id, $selectedBranches))
                                            :disabled="bebas" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $branch->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @if ($branches->isEmpty())
                            <p class="text-sm text-amber-700">Belum ada cabang. Buat dulu di menu Cabang & Radius.</p>
                        @endif
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Jam kerja</label>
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
