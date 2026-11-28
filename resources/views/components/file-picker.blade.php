@props(['name', 'accept' => '', 'hint' => 'Belum ada file dipilih'])

<div x-data="{ file: null }" class="flex items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3">
    <label class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl bg-white px-3 py-2 text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-slate-200 transition hover:bg-indigo-50 active:scale-[0.98]">
        <x-icon name="plus" class="h-4 w-4" />
        Pilih file
        <input type="file" name="{{ $name }}" accept="{{ $accept }}" class="sr-only"
            @change="file = $event.target.files[0]?.name ?? null">
    </label>
    <span class="min-w-0 flex-1 truncate text-sm" :class="file ? 'text-slate-800 font-medium' : 'text-slate-400'"
        x-text="file ?? @js($hint)"></span>
</div>
