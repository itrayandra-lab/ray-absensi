<x-app-layout>
    <x-slot name="header">@include('workspace._header', ['title' => 'Tugas'])</x-slot>
    <div class="mx-auto max-w-2xl space-y-4">
        @include('admin.partials.flash')

        <h3 class="font-semibold text-slate-800">Tugas Saya</h3>
        <section class="card divide-y divide-slate-100">
            @forelse ($mine as $task)
                <form method="POST" action="{{ route('workspace.tasks.update', $task) }}" class="flex flex-col gap-2 p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    @csrf @method('PATCH')
                    <div>
                        <p class="font-semibold text-slate-900">@can('workspace.task.detail')<a href="{{ route('workspace.tasks.show', $task) }}" class="link">{{ $task->title }}</a>@else{{ $task->title }}@endcan</p>
                        <p class="text-xs text-slate-500">Dari {{ $task->assigner->name }}@if ($task->due_date) · tenggat {{ $task->due_date->format('d M Y') }}@endif @if ($task->parent) · bagian dari "{{ $task->parent->title }}"@endif</p>
                        @if ($task->description)<p class="mt-1 text-slate-600">{{ $task->description }}</p>@endif
                    </div>
                    <select name="status" onchange="this.form.submit()" class="input w-auto" @cannot('workspace.task.edit') disabled @endcannot>
                        @foreach (\App\Models\Task::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">Belum ada tugas untuk Anda.</p>
            @endforelse
        </section>

        @if ($assignable->isNotEmpty() && auth()->user()->can('workspace.task.create'))
            <h3 class="font-semibold text-slate-800">Beri Tugas ke Bawahan</h3>
            <form method="POST" action="{{ route('workspace.tasks.store') }}" class="card space-y-4 p-5">
                @csrf
                <div>
                    <label class="label">Judul tugas</label>
                    <input name="title" value="{{ old('title') }}" required class="input">
                </div>
                <div>
                    <label class="label">Keterangan</label>
                    <textarea name="description" rows="2" class="input">{{ old('description') }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Untuk</label>
                        <select name="assigned_to" required class="input">
                            @foreach ($assignable as $person)
                                <option value="{{ $person->id }}">{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Tenggat</label>
                        <input type="date" name="due_date" value="{{ old('due_date') }}" class="input">
                    </div>
                </div>
                <div>
                    <label class="label">Bagian dari tugas saya (opsional)</label>
                    <select name="parent_id" class="input">
                        <option value="">Tugas baru</option>
                        @foreach ($mine as $task)
                            <option value="{{ $task->id }}">{{ $task->title }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn-primary">Berikan</button>
            </form>

            <h3 class="font-semibold text-slate-800">Tugas yang Saya Berikan</h3>
            <section class="card divide-y divide-slate-100">
                @forelse ($given as $task)
                    <div class="flex items-center justify-between gap-3 p-4 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $task->title }}</p>
                            <p class="text-xs text-slate-500">Untuk {{ $task->assignee->name }} · {{ \App\Models\Task::STATUSES[$task->status] }}</p>
                        </div>
                        @can('workspace.task.delete')
                        <form method="POST" action="{{ route('workspace.tasks.destroy', $task) }}" data-confirm="Hapus tugas ini?" data-confirm-title="Hapus tugas" data-confirm-text="Hapus" data-confirm-tone="danger">
                            @csrf @method('DELETE')
                            <button class="link-danger">Hapus</button>
                        </form>
                        @endcan
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada tugas yang Anda berikan.</p>
                @endforelse
            </section>
        @endif
    </div>
</x-app-layout>
