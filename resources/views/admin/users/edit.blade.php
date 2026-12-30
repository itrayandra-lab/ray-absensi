<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Atur akses: {{ $user->name }}</h2>
    </x-slot>

    <div>
        <div class=" space-y-4">
            @include('admin.partials.flash')
            @if ($errors->any())
                <div class="alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card p-5 sm:p-6 space-y-6"
                x-data="{ submitting: false, createSso: {{ old('create_sso', true) ? 'true' : 'false' }}, password: '', submitLabel() { return this.submitting ? (this.createSso && this.password.length >= 8 ? 'Membuat akun SSO...' : 'Menyimpan...') : 'Simpan akses'; } }"
                x-init="window.addEventListener('pageshow', () => submitting = false)"
                @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }">
                @csrf
                @method('PUT')

                <div>
                    <p class="label">Role</p>
                    <div class="mt-2 space-y-2">
                        @foreach ($roles as $role)
                            <label class="flex items-center gap-3 text-sm">
                                <input type="checkbox" name="roles[]" value="{{ $role->name }}"
                                    @checked(in_array($role->name, old('roles', $user->roles->pluck('name')->all())))
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                <span class="font-medium">{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="hint mt-2">Hak akses setiap role diatur di menu Role & Hak Akses.</p>
                </div>

                <div>
                    <label class="label" for="branch_id">Cabang</label>
                    <select id="branch_id" name="branch_id" class="input">
                        <option value="">Tanpa cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $user->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <p class="hint mt-2">Dipakai untuk admin cabang. Pengguna dengan akses semua cabang tidak perlu cabang.</p>
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-5">
                    <p class="label">Reset password</p>
                    <input type="password" name="password" x-model="password" placeholder="Password baru (kosongkan jika tidak diubah)" class="input" autocomplete="new-password">
                    <input type="password" name="password_confirmation" placeholder="Ulangi password baru" class="input" autocomplete="new-password">
                    <p class="hint">Minimal 8 karakter. Sampaikan password baru ke pengguna lewat jalur yang aman.</p>

                    @php
                        $ssoEmployeeId = $user->employee?->employee_code ?? $user->username;
                        $ssoEmail = $user->email ?? $user->employee?->email ?? ($ssoEmployeeId ? "{$ssoEmployeeId}@rayandra.com" : null);
                        $ssoEmailAuto = ! $user->email && ! $user->employee?->email && $ssoEmployeeId;
                    @endphp
                    @if ($user->sso_sub)
                        <p class="hint">Sudah terhubung ke SSO Raycorp<span class="text-slate-400"> (sub: {{ $user->sso_sub }})</span>. User bisa langsung login ke SSO Raycorp dengan ID karyawan + password SSO-nya.</p>
                    @elseif (! ($ssoConfigured ?? false))
                        <p class="text-sm text-amber-700">Integrasi SSO Raycorp belum dikonfigurasi di server (SSO_BASE_URL / SSO_API_CLIENT_ID / SSO_API_CLIENT_SECRET). Hubungi admin sistem.</p>
                    @elseif ($ssoEmployeeId)
                        <label class="inline-flex cursor-pointer items-start gap-2">
                            <input type="checkbox" name="create_sso" value="1" x-model="createSso" @checked(old('create_sso', true)) class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="text-sm font-medium text-slate-800">Buat akun SSO Raycorp dengan password ini</span>
                                <span class="hint block">
                                    Nama: <span class="font-medium">{{ $user->employee?->name ?? $user->name }}</span> ·
                                    ID karyawan / username: <span class="font-medium">{{ $ssoEmployeeId }}</span> ·
                                    Email: <span class="font-medium">{{ $ssoEmail }}</span>@if ($ssoEmailAuto) (otomatis dibuat) @endif
                                </span>
                                <span class="hint block">Tinggal isi password di atas — password itu memperbarui password di aplikasi ini sekaligus dipakai membuat akun SSO. User login ke SSO hanya dengan ID karyawan + password ini (email tidak bisa dipakai login).</span>
                            </span>
                        </label>
                    @else
                        <p class="hint">Akun ini belum punya ID karyawan/username, jadi akun SSO belum bisa dibuat otomatis. Hubungkan dulu ke data karyawan di bawah.</p>
                    @endif
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="submitting" :aria-busy="submitting" :class="submitting && 'opacity-70'">
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitLabel()">Simpan akses</span>
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary" x-show="!submitting">Batal</a>
                </div>
            </form>

            @can('users.link_employee')
                <form method="POST" action="{{ route('admin.users.employee', $user) }}" class="card space-y-3 p-5 sm:p-6">
                    @csrf @method('PUT')
                    <p class="label">Data karyawan</p>
                    @if ($user->employee)
                        <p class="text-sm text-slate-600">Terhubung ke <span class="font-medium">{{ $user->employee->employee_code }} · {{ $user->employee->name }}</span></p>
                    @else
                        <p class="text-sm text-amber-700">Akun ini belum terhubung ke data karyawan.</p>
                    @endif
                    @php
                        $employeeOptions = $freeEmployees->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'code' => $e->employee_code, 'company' => $e->company?->nama ?? '-'])->values();
                    @endphp
                    <script>
                        function linkEmployeePicker(options, currentId) {
                            return {
                                open: false, q: '', selectedId: currentId || '',
                                get selected() { return options.find(o => String(o.id) === String(this.selectedId)) || null; },
                                get filtered() {
                                    const term = this.q.trim().toLowerCase();
                                    return term ? options.filter(o => (o.name + ' ' + o.code + ' ' + o.company).toLowerCase().includes(term)) : options;
                                },
                                choose(id) { this.selectedId = id; this.open = false; this.q = ''; },
                                toggle() { this.open = !this.open; if (this.open) this.$nextTick(() => this.$refs.search?.focus()); },
                            };
                        }
                    </script>
                    {{-- Karyawan saat ini ikut jadi pilihan supaya tidak hilang dari daftar --}}
                    <div x-data="linkEmployeePicker(@js($employeeOptions->when($user->employee, fn ($c) => $c->prepend(['id' => $user->employee->id, 'name' => $user->employee->name, 'code' => $user->employee->employee_code, 'company' => $user->employee->company?->nama ?? '-']))->values()), {{ (int) $user->employee?->id }})"
                         @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <input type="hidden" name="employee_id" :value="selectedId">

                        <button type="button" @click="toggle()" :aria-expanded="open.toString()"
                            class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 text-left text-sm shadow-sm transition hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                            <span class="min-w-0 truncate" :class="selected ? 'text-slate-900' : 'text-slate-400'"
                                x-text="selected ? selected.code + ' · ' + selected.name : '— tidak terhubung —'"></span>
                            <x-icon name="chevron" class="h-4 w-4 shrink-0 text-slate-400 transition" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                            class="absolute z-30 mt-2 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
                            <div class="border-b border-slate-100 p-2">
                                <input x-ref="search" x-model="q" type="search" placeholder="Cari nama, ID karyawan, atau perusahaan"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                            </div>
                            <ul class="max-h-72 overflow-y-auto p-1.5" role="listbox">
                                <li>
                                    <button type="button" @click="choose('')" class="w-full rounded-xl px-3 py-2.5 text-left text-sm text-rose-700 transition hover:bg-rose-50">Putuskan dari karyawan</button>
                                </li>
                                <template x-for="item in filtered" :key="item.id">
                                    <li>
                                        <button type="button" @click="choose(item.id)" role="option"
                                            class="flex w-full flex-col gap-0.5 rounded-xl px-3 py-2.5 text-left transition hover:bg-indigo-50"
                                            :class="String(selectedId) === String(item.id) ? 'bg-indigo-50' : ''">
                                            <span class="text-sm font-medium text-slate-900" x-text="item.name"></span>
                                            <span class="text-xs text-slate-500" x-text="item.code + ' · ' + item.company"></span>
                                        </button>
                                    </li>
                                </template>
                                <li x-show="filtered.length === 0" class="px-3 py-6 text-center text-sm text-slate-500">Tidak ada karyawan yang cocok.</li>
                            </ul>
                        </div>
                    </div>
                    <p class="hint">Hanya karyawan yang belum punya akun yang tampil. Username akun akan diisi dari ID karyawan.</p>
                    <button class="btn-primary">Simpan hubungan</button>
                </form>
            @endcan

            @can('users.delete')
                @unless ($user->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="card space-y-3 border-rose-200 p-5"
                        data-confirm="Hapus akun {{ $user->name }} secara permanen? Tindakan ini tidak bisa dibatalkan." data-confirm-title="Hapus akun" data-confirm-text="Hapus" data-confirm-tone="danger">
                        @csrf @method('DELETE')
                        <p class="text-sm font-semibold text-rose-700">Hapus akun</p>
                        <p class="hint">Akun login dihapus permanen. Data karyawan tetap ada dan hanya terlepas dari akun ini.</p>
                        <button class="btn-danger">Hapus akun</button>
                    </form>
                @endunless
            @endcan
        </div>
    </div>
</x-app-layout>
