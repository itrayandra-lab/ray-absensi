{{-- Toolbar tabel: pencarian, filter, dan jumlah baris per halaman.
     Variabel: $placeholder (string), $filters (list: name, label, options[value => label]), $hidden (name => value) --}}
@php
    $perPageOptions = ['10' => '10', '25' => '25', '50' => '50', '100' => '100', '1000' => '1000', 'all' => 'Semua'];
    $currentPerPage = (string) request('per_page', '25');
@endphp
<form method="GET" class="card grid grid-cols-2 items-end gap-3 p-4 text-sm sm:flex sm:flex-wrap" data-live-filter>
    @foreach ($hidden ?? [] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    <div class="col-span-2 sm:min-w-[14rem] sm:flex-1">
        <label class="label" for="list-q">Cari</label>
        <input id="list-q" type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder ?? 'Cari…' }}" class="input">
    </div>

    @foreach ($filters ?? [] as $filter)
        <div class="min-w-0">
            <label class="label" for="filter-{{ $filter['name'] }}">{{ $filter['label'] }}</label>
            <select id="filter-{{ $filter['name'] }}" name="{{ $filter['name'] }}" class="input !w-full sm:!w-auto">
                <option value="">Semua</option>
                @foreach ($filter['options'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) request($filter['name']) === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endforeach

    <div class="min-w-0">
        <label class="label" for="list-per-page">Tampilkan</label>
        <select id="list-per-page" name="per_page" class="input !w-full sm:!w-auto">
            @foreach ($perPageOptions as $value => $label)
                <option value="{{ $value }}" @selected($currentPerPage === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="flex gap-2 sm:w-auto">
        <a href="{{ url()->current() }}" class="btn-secondary w-full sm:w-auto">Reset</a>
    </div>
</form>
