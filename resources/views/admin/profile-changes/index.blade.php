<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Persetujuan Perubahan Data</h2>
    </x-slot>

    <div>
        <div class="space-y-4">
            @include('admin.partials.flash')

            {{-- Filter --}}
            <form method="GET" action="{{ route('admin.profile-changes.index') }}" class="card grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-6 lg:items-end" data-live-filter>
                <div>
                    <label class="label" for="pc-section">Bagian</label>
                    <select id="pc-section" name="section" class="input">
                        <option value="">Semua bagian</option>
                        <option value="pribadi" @selected($section === 'pribadi')>Data Pribadi</option>
                        <option value="identitas" @selected($section === 'identitas')>Data Identitas</option>
                        <option value="karyawan" @selected($section === 'karyawan')>Data Karyawan</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="pc-status">Tampilkan</label>
                    <select id="pc-status" name="status" class="input">
                        <option value="pending" @selected($status === 'pending')>Menunggu persetujuan ({{ $statusCounts['pending'] }})</option>
                        <option value="approved" @selected($status === 'approved')>Disetujui ({{ $statusCounts['approved'] }})</option>
                        <option value="rejected" @selected($status === 'rejected')>Ditolak ({{ $statusCounts['rejected'] }})</option>
                        <option value="all" @selected($status === 'all')>Semua ({{ $statusCounts['all'] }})</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="label" for="pc-q">Cari</label>
                    <input id="pc-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau ID karyawan" class="input">
                </div>
                <div class="flex items-end gap-2">
                    <a href="{{ route('admin.profile-changes.index') }}" class="btn-secondary whitespace-nowrap">Reset</a>
                </div>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Bagian &amp; Diajukan</th>
                            <th>Perubahan</th>
                            <th>Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            @php($r = $item['model'])
                            <tr class="align-top">
                                {{-- Karyawan dan cabang --}}
                                <td>
                                    <div class="font-medium text-slate-900">{{ $r->employee->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $r->employee->employee_code }}</div>
                                    <div class="text-xs text-slate-600">{{ $r->employee->branch?->name ?? '-' }}</div>
                                </td>

                                {{-- Bagian data dan waktu pengajuan --}}
                                <td class="whitespace-nowrap text-sm">
                                    @if ($r->section === 'pribadi') <span class="badge-slate">Data Pribadi</span>
                                    @elseif ($r->section === 'identitas') <span class="badge-amber">Data Identitas</span>
                                    @else <span class="badge-slate">Data Karyawan</span> @endif
                                    <div class="mt-1.5 text-xs text-slate-500">{{ $r->created_at->translatedFormat('d M Y H:i') }}</div>
                                    @if ($r->requester)
                                        <div class="text-xs text-slate-500">oleh {{ $r->requester->name }}</div>
                                    @endif
                                </td>

                                {{-- Rincian perubahan: nilai sekarang -> diajukan --}}
                                <td class="min-w-[16rem] text-sm">
                                    <ul class="space-y-1.5">
                                        @foreach ($item['rows'] as [$label, $old, $new])
                                            <li>
                                                <span class="text-slate-600">{{ $label }}:</span>
                                                <span class="text-slate-400 line-through decoration-slate-300">{{ $old }}</span>
                                                <span class="text-slate-400" aria-hidden="true">→</span>
                                                <span class="font-medium text-slate-900">{{ $new }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                {{-- Keputusan persetujuan --}}
                                <td class="min-w-[13rem]">
                                    @if ($r->status === 'pending')
                                        <span class="badge-amber">Menunggu persetujuan</span>
                                        @if ($item['locked'])
                                            <p class="mt-2 text-xs text-amber-700">Berisi data sensitif. Hanya yang punya izin “Lihat dan ubah data sensitif karyawan” yang bisa menyetujui.</p>
                                        @else
                                            <div class="mt-2 space-y-2">
                                                <form method="POST" action="{{ route('admin.profile-changes.reject', $r) }}" class="space-y-2">
                                                    @csrf
                                                    <input type="text" name="review_note" maxlength="500" placeholder="Alasan (opsional)" class="input !py-1.5 text-xs" aria-label="Alasan penolakan">
                                                    <button type="submit" class="btn-secondary btn-sm !text-rose-700" data-confirm="Tolak perubahan data {{ $r->employee->name }}?" data-confirm-text="Tolak" data-confirm-tone="danger">Tolak</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.profile-changes.approve', $r) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-success btn-sm" data-confirm="Setujui perubahan data {{ $r->employee->name }}? Data karyawan akan langsung diperbarui." data-confirm-text="Setujui">Setujui</button>
                                                </form>
                                            </div>
                                        @endif
                                    @elseif ($r->status === 'approved')
                                        <span class="badge-green">Disetujui</span>
                                        <div class="mt-1.5 text-xs text-slate-500">
                                            {{ $r->reviewed_at?->translatedFormat('d M Y H:i') }}@if ($r->reviewer) oleh {{ $r->reviewer->name }} @endif
                                        </div>
                                    @elseif ($r->status === 'rejected')
                                        <span class="badge-red">Ditolak</span>
                                        <div class="mt-1.5 text-xs text-slate-500">
                                            {{ $r->reviewed_at?->translatedFormat('d M Y H:i') }}@if ($r->reviewer) oleh {{ $r->reviewer->name }} @endif
                                        </div>
                                        @if ($r->review_note)
                                            <div class="mt-1 text-xs text-slate-500">“{{ $r->review_note }}”</div>
                                        @endif
                                    @else
                                        <span class="badge-slate">{{ $r->status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Data tidak ditemukan. Coba gunakan filter lainnya.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $items])
            </div>
        </div>
    </div>
</x-app-layout>
