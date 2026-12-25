<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">{{ $person->name }}</h2>
            <a href="{{ route('admin.workspace.worklogs') }}" class="btn-secondary">Kembali</a>
        </div>
    </x-slot>
    <div class="space-y-4">
        <p class="text-sm text-slate-500">{{ $person->position?->name ?? 'Tanpa jabatan' }}{{ $person->division ? ' · '.$person->division->name : '' }}</p>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Tugas</th><th>Dari</th><th>Tenggat</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($tasks as $task)
                        <tr>
                            <td class="font-medium">{{ $task->title }}</td>
                            <td>{{ $task->assigner->name }}</td>
                            <td class="whitespace-nowrap">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                            <td>{{ \App\Models\Task::STATUSES[$task->status] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada tugas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Tanggal</th><th>Aktivitas</th><th>Hasil</th><th>Kendala</th><th>Catatan</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap">{{ $log->work_date->format('d M Y') }}</td>
                            <td class="min-w-[14rem]">{{ $log->activity }}</td>
                            <td>{{ $log->result ?: '-' }}</td>
                            <td class="{{ $log->issue ? 'text-rose-700' : '' }}">{{ $log->issue ?: '-' }}</td>
                            <td>{{ $log->notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada jurnal.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $logs])
        </div>
    </div>
</x-app-layout>
