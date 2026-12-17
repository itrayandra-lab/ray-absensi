<x-app-layout>
    <x-slot name="header">
        @include('profile.partials.back-header', ['title' => match ($section) { 'pribadi' => 'Ubah Data Diri', 'identitas' => 'Ubah Identitas & Rekening', default => 'Ubah Kepegawaian' }])
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4">
        <p class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Perubahan tidak langsung berlaku. HR akan meninjau pengajuan Anda, lalu data diperbarui setelah disetujui.</p>

        @if ($pending)
            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Masih ada pengajuan yang menunggu persetujuan HR. Tunggu sampai diproses sebelum mengajukan lagi.</p>
        @endif

        <form method="POST" action="{{ route(match ($section) { 'pribadi' => 'profile.personal.update', 'identitas' => 'profile.identity.update', default => 'profile.employee.update' }) }}" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70">
            @csrf
            @foreach ($fields as $field)
                @php([$name, $label, $type] = $field)
                @php($options = $field[3] ?? [])
                <div>
                    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                    @if ($type === 'select')
                        <select id="{{ $name }}" name="{{ $name }}" @disabled($pending) class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">- Kosongkan -</option>
                            @foreach ($options as $value => $text)
                                <option value="{{ $value }}" @selected((string) old($name, $employee->{$name}) === (string) $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type === 'date' ? 'date' : ($type === 'email' ? 'email' : 'text') }}"
                            value="{{ old($name, $type === 'date' ? $employee->{$name}?->format('Y-m-d') : $employee->{$name}) }}" @disabled($pending)
                            class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @endif
                    <x-input-error :messages="$errors->get($name)" class="mt-1" />
                </div>
            @endforeach

            <button type="submit" @disabled($pending) class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">Ajukan ke HR</button>
        </form>
    </div>
</x-app-layout>
