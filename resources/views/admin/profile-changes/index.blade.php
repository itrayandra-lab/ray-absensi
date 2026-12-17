<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Perubahan Data Profil</h2>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-4">
        @if (session('status'))
            <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        @forelse ($items as $item)
            @php($r = $item['model'])
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900">{{ $r->employee->name }}</h3>
                        <p class="text-xs text-slate-500">
                            ID {{ $r->employee->employee_code }} · {{ $r->section === 'pribadi' ? 'Data Pribadi' : 'Data Karyawan' }} · diajukan {{ $r->created_at->translatedFormat('d M Y H:i') }}{{ $r->requester ? ' oleh '.$r->requester->name : '' }}
                        </p>
                    </div>
                </div>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-1 pr-2 font-medium">Field</th>
                            <th class="py-1 pr-2 font-medium">Sekarang</th>
                            <th class="py-1 font-medium">Diajukan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($item['rows'] as [$label, $old, $new])
                            <tr>
                                <td class="py-2 pr-2 text-slate-600">{{ $label }}</td>
                                <td class="py-2 pr-2 text-slate-500">{{ $old }}</td>
                                <td class="py-2 font-medium text-slate-900">{{ $new }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($item['locked'])
                    <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Pengajuan ini berisi data sensitif. Hanya yang punya izin "Lihat dan ubah data sensitif karyawan" yang bisa menyetujui.</p>
                @else
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                        <form method="POST" action="{{ route('admin.profile-changes.reject', $r) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="review_note" placeholder="Alasan (opsional)" class="rounded-xl border-slate-200 text-sm">
                            <button type="submit" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-rose-600 ring-1 ring-rose-200 hover:bg-rose-50">Tolak</button>
                        </form>
                        <form method="POST" action="{{ route('admin.profile-changes.approve', $r) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 sm:w-auto">Setujui</button>
                        </form>
                    </div>
                @endif
            </section>
        @empty
            <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 ring-1 ring-slate-200/70">Tidak ada pengajuan yang menunggu persetujuan.</p>
        @endforelse
    </div>
</x-app-layout>
