<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Preview Import Nilai Assessment</h2>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')

        <p class="text-sm text-slate-600">{{ session('assessment_preview_name') }} · {{ $title }}</p>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'total' => ['Total baris', 'bg-slate-100 text-slate-700'],
                'ready' => ['Siap diimpor', 'bg-emerald-50 text-emerald-700'],
                'update' => ['Sudah ada (diperbarui)', 'bg-sky-50 text-sky-700'],
                'duplicate' => ['Duplikat di file', 'bg-amber-50 text-amber-700'],
                'skip' => ['Terlewat/bermasalah', 'bg-rose-50 text-rose-700'],
            ] as $key => [$label, $tone])
                <div class="card p-4 text-center">
                    <p class="text-2xl font-extrabold tabular-nums">{{ $preview['summary'][$key] }}</p>
                    <p class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $tone }}">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Karyawan</th>
                        <th>Nama di Excel</th>
                        <th>Karyawan di Sistem</th>
                        <th>Nilai</th>
                        <th>Link</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($preview['rows'] as $row)
                        <tr>
                            <td>{{ $row['no'] }}</td>
                            <td class="font-mono text-xs">{{ $row['code'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['employee_name'] ?? '—' }}</td>
                            <td>{{ $row['score'] !== '' ? $row['score'] : '—' }}</td>
                            <td>
                                @if ($row['link'])
                                    <a href="{{ $row['link'] }}" target="_blank" rel="noopener noreferrer" class="link">{{ \Illuminate\Support\Str::limit($row['link'], 45) }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $row['notes'] ?: '—' }}</td>
                            <td>
                                @if ($row['status'] === 'ready')
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Siap</span>
                                @elseif ($row['status'] === 'update')
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700">Sudah ada</span>
                                @elseif ($row['status'] === 'duplicate')
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Duplikat</span>
                                @else
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">Terlewat</span>
                                @endif
                                <span class="block text-xs font-normal text-slate-400">{{ $row['message'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Tidak ada baris data di file.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.assessments.import.store') }}" class="card space-y-4 p-5 sm:p-6" x-data="{ confirmed: false }">
            @csrf
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="confirm" value="1" required x-model="confirmed" class="mt-0.5 h-4 w-4 shrink-0 accent-indigo-600">
                <span>Data sudah benar.</span>
            </label>
            @error('confirm')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50" :disabled="!confirmed">Import Sekarang</button>
                <a href="{{ route('admin.assessments.import') }}" class="btn-secondary">Upload File Lain</a>
                <a href="{{ route('admin.assessments.index') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
