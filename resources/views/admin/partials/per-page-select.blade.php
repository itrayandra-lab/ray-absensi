<div>
    <label class="label" for="per-page-select">Tampilkan</label>
    <select id="per-page-select" name="per_page" class="input !w-auto">
        @foreach (['10' => '10', '25' => '25', '50' => '50', '100' => '100', '1000' => '1000', 'all' => 'Semua'] as $value => $label)
            <option value="{{ $value }}" @selected((string) request('per_page', '25') === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
