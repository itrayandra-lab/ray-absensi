<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Nilai Assessment</h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.assessments.import') }}" class="btn-secondary">Import Excel</a>
                <a href="{{ route('admin.assessments.create') }}" class="btn-primary">+ Nilai Assessment</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @include('admin.partials.flash')
        @if (session('warnings'))
            <div class="alert-warning">
                <div class="space-y-0.5">
                    <p class="font-semibold">Baris terlewat:</p>
                    @foreach (session('warnings') as $warning)
                        <p>{{ $warning }}</p>
                    @endforeach
                </div>
            </div>
        @endif
        @include('admin.partials.list-toolbar', ['placeholder' => 'Cari karyawan, kode, judul, atau link'])

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Judul</th>
                        <th>Nilai</th>
                        <th>Tanggal</th>
                        <th>Link</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assessments as $assessment)
                        <tr>
                            <td class="font-medium">
                                {{ $assessment->employee?->name }}
                                @if ($assessment->employee?->employee_code)
                                    <span class="block text-xs font-normal text-slate-400">{{ $assessment->employee->employee_code }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $assessment->title }}
                                @if ($assessment->notes)
                                    <span class="block text-xs font-normal text-slate-400">{{ \Illuminate\Support\Str::limit($assessment->notes, 80) }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $assessment->score !== null ? rtrim(rtrim((string) $assessment->score, '0'), '.') : '—' }}</td>
                            <td class="whitespace-nowrap">{{ $assessment->assessed_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>
                                @if ($assessment->link)
                                    <a href="{{ $assessment->link }}" target="_blank" rel="noopener noreferrer" class="link break-all">{{ $assessment->link }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap space-x-3">
                                <a href="{{ route('admin.assessments.edit', $assessment) }}" class="link">Edit</a>
                                <form method="POST" action="{{ route('admin.assessments.destroy', $assessment) }}" class="inline" data-confirm="Hapus nilai assessment ini?" data-confirm-title="Hapus nilai assessment" data-confirm-text="Hapus" data-confirm-tone="danger">
                                    @csrf @method('DELETE')
                                    <button class="link-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada nilai assessment.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $assessments])
        </div>
    </div>
</x-app-layout>
