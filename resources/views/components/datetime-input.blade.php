@props(['name', 'value' => null])
@php $value = is_scalar($value ?? null) ? (string) $value : ''; @endphp
{{-- Tanggal + jam 24 jam; mengirim satu nilai "Y-m-dTH:i" seperti datetime-local, tanpa AM/PM --}}
<div class="flex gap-2" x-data="{ date: '{{ substr((string) $value, 0, 10) }}', time: '{{ substr((string) $value, 11, 5) }}' }">
    <input type="hidden" name="{{ $name }}" :value="date ? date + 'T' + (time || '00:00') : ''">
    <input type="date" x-model="date" class="input flex-1" {{ $attributes }}>
    <x-time-input :value="substr((string) $value, 11, 5)" class="input w-28" @input="time = $event.target.value" @change="time = $event.target.value" />
</div>
