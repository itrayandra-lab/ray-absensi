<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => 'Kepegawaian'])
    </x-slot>

    <div class="mx-auto max-w-2xl">
        @include('profile.partials.pending-changes', ['pending' => $pendingEmployee, 'editRoute' => 'profile.employee.edit'])
        @if ($employee)
            <section class="-mx-4 space-y-4 bg-white px-5 py-6 sm:mx-0 sm:rounded-2xl sm:p-6 sm:shadow-sm sm:ring-1 sm:ring-slate-200/70">
                <dl class="grid gap-3 sm:grid-cols-2">
                    @foreach ($employeeRows as [$label, $value])
                        <div class="rounded-xl bg-slate-50 p-3 {{ in_array($label, ['Cabang absen utama', 'Lokasi izin tambahan', 'Template jam kerja']) ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-sm font-medium text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="text-xs text-slate-400">Ada yang perlu diperbarui? Ajukan perubahan, lalu HR akan meninjaunya sebelum data Anda diubah.</p>
            </section>
        @else
            <section class="card p-5">
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Akun ini belum terhubung ke data karyawan. Hubungi HR.</p>
            </section>
        @endif
    </div>
</x-app-layout>
