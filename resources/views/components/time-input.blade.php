@props(['value' => null])
{{-- Input jam 24 jam (JJ:MM) dengan ClockPicker (file zip resmi weareoutman, lokal di resources/vendor/clockpicker).
     Inisialisasi dial jam ada di resources/js/app.js (.time-picker). Atribut pemanggil diteruskan ke <input>. --}}
@php
    $name = $attributes->get('name');
    // Tanpa name (dipakai datetime-input, nilai sebenarnya di hidden input) jangan panggil old(null):
    // old(null) mengembalikan SELURUH array _old_input -> htmlspecialchars(array) error.
    $displayValue = is_scalar($value ?? null) ? (string) $value : '';
    $oldValue = $name ? old($name, $displayValue) : $displayValue;
    $displayValue = is_scalar($oldValue) ? (string) $oldValue : $displayValue;
@endphp
<input type="text" name="{{ $name }}" value="{{ $displayValue }}" maxlength="5" placeholder="00:00" inputmode="numeric" autocomplete="off" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Format 24 jam JJ:MM, contoh 08:30" {{ $attributes->merge(['class' => 'input time-picker']) }}>
