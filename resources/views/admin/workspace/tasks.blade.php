<x-app-layout>
    <x-slot name="header"><h2 class="page-title">Pantau Tugas</h2></x-slot>
    <div class="space-y-4">
        @include('admin.partials.list-toolbar', [
            'placeholder' => 'Cari tugas, pemberi, atau penerima',
            'filters' => [['name' => 'status', 'label' => 'Status', 'options' => \App\Models\Task::STATUSES]],
        ])
        <div class="card overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Tugas</th><th>Dari</th><th>Untuk</th><th>Tenggat</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($items as $task)
                        <tr>
                            <td class="font-medium">{{ $task->title }}</td>
                            <td>{{ $task->assigner->name }}</td>
                            <td>{{ $task->assignee->name }}</td>
                            <td class="whitespace-nowrap {{ $task->due_date && $task->due_date->isPast() && $task->status !== 'done' ? 'text-rose-700' : '' }}">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                            <td>{{ \App\Models\Task::STATUSES[$task->status] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada tugas.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('admin.partials.list-footer', ['rows' => $items])
        </div>
    </div>
</x-app-layout>
