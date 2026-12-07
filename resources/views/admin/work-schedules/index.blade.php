<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Pengaturan Jam Kerja</h2>
            <a href="{{ route('admin.work-schedules.create') }}" class="btn-primary">+ Template</a>
        </div>
    </x-slot>

    <div>
        <div class="max-w-5xl space-y-4">
            @include('admin.partials.flash')

            @include('admin.partials.list-toolbar', ['placeholder' => 'Cari nama template jam kerja'])

<div class="card overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Jam kerja per hari</th>
                            <th>Toleransi</th>
                            <th>Dipakai</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schedules as $schedule)
                            <tr>
                                <td class="font-medium">{{ $schedule->name }}</td>
                                <td>{{ $schedule->summary() }}</td>
                                <td>{{ $schedule->late_tolerance_minutes }} menit</td>
                                <td>{{ $schedule->employees_count }} karyawan</td>
                                <td class="text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.work-schedules.edit', $schedule) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('admin.work-schedules.destroy', $schedule) }}" class="inline" data-confirm="Hapus template ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-title="Hapus template" data-confirm-text="Hapus" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <button class="link-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada template. Contoh: Pabrik Sen–Jum 08:00–17:00, Marketing Sen–Sab 09:00–17:00.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('admin.partials.list-footer', ['rows' => $schedules])
            </div>
        </div>
    </div>
</x-app-layout>
