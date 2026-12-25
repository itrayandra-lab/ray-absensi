<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Kompensa</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')

        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('payslips.index') }}" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="clipboard" class="h-6 w-6" /></span>
                <span class="block font-semibold text-slate-900">Slip Gaji</span>
                <span class="mt-0.5 block text-xs text-slate-500">Slip gaji final dan PDF.</span>
            </a>
            <a href="{{ route('loans.index') }}" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="inbox" class="h-6 w-6" /></span>
                <span class="block font-semibold text-slate-900">Pinjaman</span>
                <span class="mt-0.5 block text-xs text-slate-500">Pinjaman saya (lihat saja).</span>
            </a>
            <a href="{{ route('deductions.index') }}" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-rose-50 text-rose-600"><x-icon name="chart" class="h-6 w-6" /></span>
                <span class="block font-semibold text-slate-900">Potongan Rutin</span>
                <span class="mt-0.5 block text-xs text-slate-500">Potongan rutin dan realisasinya.</span>
            </a>
        </div>
    </div>
</x-app-layout>
