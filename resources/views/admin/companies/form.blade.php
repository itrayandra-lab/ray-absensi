<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $company->exists ? 'Edit Perusahaan' : 'Tambah Perusahaan' }}</h2>
    </x-slot>

    <div>
        <div class="max-w-2xl">
            @include('admin.partials.flash')

            <form method="POST" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}"
                class="card space-y-5 p-5 sm:p-6">
                @csrf
                @if ($company->exists) @method('PUT') @endif


                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Kode</label>
                        <input name="code" value="{{ old('code', $company->code) }}" required maxlength="10" class="input">
                    </div>
                    <div>
                        <label class="label">Nama perusahaan</label>
                        <input name="nama" value="{{ old('nama', $company->nama) }}" required class="input">
                    </div>
                </div>

                <div>
                    <label class="label">Alamat</label>
                    <textarea name="address" rows="2" class="input">{{ old('address', $company->address) }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $company->email) }}" class="input">
                    </div>
                    <div>
                        <label class="label">Telepon</label>
                        <input name="phone" value="{{ old('phone', $company->phone) }}" class="input">
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.companies.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
