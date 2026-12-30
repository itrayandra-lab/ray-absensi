<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Verifikasi WhatsApp</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')

        <form method="GET" action="{{ route('admin.whatsapp-verifications.index') }}" class="card grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-6 lg:items-end" data-live-filter>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="label" for="wv-q">Cari</label>
                <input id="wv-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, ID karyawan, atau nomor WhatsApp" class="input">
            </div>
            <div class="flex items-end gap-2">
                <a href="{{ route('admin.whatsapp-verifications.index') }}" class="btn-secondary whitespace-nowrap">Reset</a>
            </div>
        </form>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Nomor WhatsApp</th>
                        <th>Waktu Verifikasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($verifications as $v)
                        @php
                            $employee = $v->employee;
                            $currentPhone = $employee?->phone ? preg_replace('/\D+/', '', $employee->phone) : null;
                            $verifiedPhone = preg_replace('/\D+/', '', (string) $v->phone);
                            $isCurrent = $currentPhone && $currentPhone === $verifiedPhone;
                        @endphp
                        <tr class="align-top">
                            <td>
                                <div class="font-medium text-slate-900">{{ $employee->name ?? $v->user?->name ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $employee->employee_code ?? '-' }}</div>
                                @if ($employee?->branch)
                                    <div class="text-xs text-slate-600">{{ $employee->branch->name }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="font-mono text-sm text-slate-900">{{ $v->phone }}</span>
                            </td>
                            <td class="whitespace-nowrap text-sm text-slate-600">
                                {{ $v->verified_at?->translatedFormat('d M Y H:i') ?? '-' }}
                                @if ($v->verified_at)
                                    <div class="text-xs text-slate-400">{{ $v->verified_at->diffForHumans() }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($isCurrent)
                                    <span class="badge-green">Nomor aktif</span>
                                @else
                                    <span class="badge-slate">Riwayat / diganti</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada verifikasi WhatsApp.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $verifications])
        </div>
    </div>
</x-app-layout>
