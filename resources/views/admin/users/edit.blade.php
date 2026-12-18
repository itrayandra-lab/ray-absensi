<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Atur akses: {{ $user->name }}</h2>
    </x-slot>

    <div>
        <div class="max-w-xl space-y-4">
            @include('admin.partials.flash')
            @if ($errors->any())
                <div class="alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card p-5 sm:p-6 space-y-6">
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
                    <input type="password" name="password" placeholder="Password baru (kosongkan jika tidak diubah)" class="input" autocomplete="new-password">
                    <input type="password" name="password_confirmation" placeholder="Ulangi password baru" class="input" autocomplete="new-password">
                    <p class="hint">Minimal 8 karakter. Sampaikan password baru ke pengguna lewat jalur yang aman.</p>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan akses</button>
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>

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
