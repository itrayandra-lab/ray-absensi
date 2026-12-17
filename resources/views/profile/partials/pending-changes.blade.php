@if (session('status'))
    <p class="mb-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
@endif
@if (session('error'))
    <p class="mb-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{{ session('error') }}</p>
@endif
@if ($pending)
    <div class="mb-4 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">
        Ada perubahan yang menunggu persetujuan HR (diajukan {{ $pending->created_at->translatedFormat('d M Y H:i') }}). Data lama tetap berlaku sampai disetujui.
    </div>
@endif
@can('profil.edit')
    @if ($employee)
        <div class="mb-4 flex justify-end">
            <a href="{{ route($editRoute) }}" class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 sm:w-auto">Perubahan Data</a>
        </div>
    @endif
@endcan
