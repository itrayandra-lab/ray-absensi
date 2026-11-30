<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat akun karyawan</h1>
        <p class="mt-1 text-sm text-slate-500">Pilih nama Anda dari daftar, lalu buat email dan password untuk login.</p>
    </div>

    @php
        $options = $employees->map(fn ($e) => [
            'id' => $e->id,
            'name' => $e->name,
            'code' => $e->employee_code,
            'company' => $e->company?->nama ?? '-',
        ])->values();
    @endphp

    <script>
        window.employeeOptions = @json($options);

        function employeePicker(initialId) {
            return {
                open: false,
                q: '',
                selectedId: initialId || '',
                get selected() {
                    return window.employeeOptions.find(o => String(o.id) === String(this.selectedId)) || null;
                },
                get filtered() {
                    const term = this.q.trim().toLowerCase();
                    if (!term) return window.employeeOptions;
                    return window.employeeOptions.filter(o =>
                        (o.name + ' ' + o.code + ' ' + o.company).toLowerCase().includes(term));
                },
                choose(item) {
                    this.selectedId = item.id;
                    this.open = false;
                    this.q = '';
                },
                toggle() {
                    this.open = !this.open;
                    if (this.open) this.$nextTick(() => this.$refs.search?.focus());
                },
            };
        }
    </script>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" x-data="{ show: false }">
        @csrf

        <div x-data="employeePicker({{ (int) old('employee_id', 0) }})" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
            <x-input-label value="Nama karyawan" />
            <input type="hidden" name="employee_id" :value="selectedId" required>

            <button type="button" @click="toggle()" :aria-expanded="open.toString()"
                class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 text-left text-sm shadow-sm transition hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                <span class="min-w-0 truncate" :class="selected ? 'text-slate-900' : 'text-slate-400'"
                    x-text="selected ? selected.name + ' · ' + selected.code : '— pilih nama Anda —'"></span>
                <x-icon name="chevron" class="h-4 w-4 shrink-0 text-slate-400 transition" x-bind:class="open ? 'rotate-180' : ''" />
            </button>

            <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                class="absolute z-30 mt-2 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
                <div class="border-b border-slate-100 p-2">
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input x-ref="search" x-model="q" type="search" placeholder="Cari nama, ID karyawan, atau perusahaan"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                    </div>
                </div>

                <ul class="max-h-72 overflow-y-auto p-1.5" role="listbox">
                    <template x-for="item in filtered" :key="item.id">
                        <li>
                            <button type="button" @click="choose(item)" role="option" :aria-selected="(String(selectedId) === String(item.id)).toString()"
                                class="flex w-full flex-col gap-0.5 rounded-xl px-3 py-2.5 text-left transition hover:bg-indigo-50"
                                :class="String(selectedId) === String(item.id) ? 'bg-indigo-50' : ''">
                                <span class="text-sm font-medium text-slate-900" x-text="item.name"></span>
                                <span class="text-xs text-slate-500" x-text="item.code + ' · ' + item.company"></span>
                            </button>
                        </li>
                    </template>
                    <li x-show="filtered.length === 0" class="px-3 py-8 text-center text-sm text-slate-500">Tidak ada nama yang cocok.</li>
                </ul>
            </div>

            <p class="mt-1 text-xs text-slate-500">Hanya karyawan yang sudah didaftarkan HR dan belum punya akun.</p>

            <div class="mt-4">
                <x-input-label for="nik" value="ID karyawan (login Anda)" />
                <input id="nik" type="text" readonly tabindex="-1"
                    :value="selected ? selected.code : ''"
                    placeholder="Terisi otomatis setelah memilih nama"
                    class="block w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 font-mono text-sm text-slate-700">
                <p class="mt-1 text-xs text-slate-500">Gunakan ID karyawan ini untuk login.</p>
            </div>
            <x-input-error :messages="$errors->get('employee_id')" class="mt-1.5" />
        </div>

        <div>
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <div class="relative">
                <x-text-input id="password" class="!py-3 !pr-20" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-indigo-600" x-text="show ? 'Sembunyi' : 'Lihat'">Lihat</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi password" />
            <x-text-input id="password_confirmation" class="!py-3" x-bind:type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="w-full !py-3 !text-base">Daftar</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a>
    </p>
</x-guest-layout>
