<x-app-layout>
    <x-slot name="header"><h2 class="page-title">Detail Tugas</h2></x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        <section class="card space-y-2 p-5 text-sm">
            <p class="text-base font-semibold text-slate-900">{{ $task->title }}</p>
            <p class="text-slate-500">Dari {{ $task->assigner->name }} untuk {{ $task->assignee->name }} · {{ \App\Models\Task::STATUSES[$task->status] }}@if ($task->due_date) · tenggat {{ $task->due_date->format('d M Y') }}@endif</p>
            @if ($task->parent)<p class="text-slate-500">Bagian dari: {{ $task->parent->title }}</p>@endif
            <p>{!! nl2br(e($task->description ?: 'Tanpa keterangan.')) !!}</p>
        </section>
        @if ($task->subtasks->isNotEmpty())
            <h3 class="font-semibold text-slate-800">Sub-tugas</h3>
            <section class="card divide-y divide-slate-100 text-sm">
                @foreach ($task->subtasks as $sub)
                    <p class="p-4">{{ $sub->title }} <span class="text-slate-500">· {{ $sub->assignee->name }} · {{ \App\Models\Task::STATUSES[$sub->status] }}</span></p>
                @endforeach
            </section>
        @endif
        <a href="{{ route('workspace.tasks') }}" class="btn-secondary">Kembali</a>
    </div>
</x-app-layout>
