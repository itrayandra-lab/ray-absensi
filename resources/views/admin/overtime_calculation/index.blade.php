<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Pengaturan Kalkulasi Lembur</h2>
    </x-slot>

    <div>
        <div class="space-y-6">
            @include('admin.partials.flash')

            {{-- Penjelasan --}}
            <section class="card space-y-3 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <p class="text-sm text-slate-600">
                            Sistem akan menghitung jam lembur karyawan berdasarkan ketepatan jam masuk mereka dengan aturan sebagai berikut:
                        </p>
                        <ul class="space-y-2 text-sm mt-3">
                            <li class="flex items-start gap-2">
                                <span class="text-green-600 font-bold">✓</span>
                                <span class="text-slate-700">
                                    Jika masuk <strong>tepat waktu</strong> (sebelum jam 08:00): lembur dihitung mulai jam <strong class="text-green-600">17:01</strong>
                                </span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-orange-600 font-bold">✗</span>
                                <span class="text-slate-700">
                                    Jika masuk <strong>terlambat</strong> (lewat dari jam 08:00): lembur dihitung mulai jam <strong class="text-orange-600">17:20</strong>
                                </span>
                            </li>
                        </ul>
                    </div>
                    
                    {{-- Toggle Active/Inactive --}}
                    <div class="flex-shrink-0">
                        <form method="POST" action="{{ route('admin.overtime-calculation.toggle') }}" class="inline" onchange="this.submit()">
                            @csrf
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-14 h-7 bg-slate-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                                <span class="ml-3 text-sm font-medium {{ $setting->is_active ? 'text-blue-600' : 'text-slate-500' }}">
                                    {{ $setting->is_active ? 'Aktif' : 'Non-aktif' }}
                                </span>
                            </label>
                        </form>
                    </div>
                </div>
                
                <p class="text-sm mt-4">
                    @if($setting->is_active)
                        <span class="inline-flex items-center gap-1.5 text-green-700 bg-green-50 px-3 py-1 rounded-full">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            <strong>Aturan Aktif:</strong> Perhitungan lembur menggunakan setting ini
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-slate-600 bg-slate-100 px-3 py-1 rounded-full">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                            <strong>Aturan Non-aktif:</strong> Perhitungan lembur menggunakan jam dari pengajuan
                        </span>
                    @endif
                </p>

                @if($setting->exists)
                    <p class="text-xs text-slate-500 mt-2">
                        Pengaturan saat ini:
                        <span class="font-semibold text-slate-900">
                            Batas keterlambatan jam <strong>{{ $setting->threshold_check_in ? $setting->threshold_check_in->format('H:i') : '08:00' }}</strong>, 
                            lembur (tepat waktu) <strong>{{ $setting->overtime_start_before ? $setting->overtime_start_before->format('H:i') : '17:01' }}</strong>, 
                            lembur (terlambat) <strong>{{ $setting->overtime_start_after ? $setting->overtime_start_after->format('H:i') : '17:20' }}</strong>
                        </span>
                    </p>
                @endif
            </section>

            {{-- Form Pengaturan --}}
            <form method="POST" action="{{ route('admin.overtime-calculation.store') }}" class="card space-y-5 p-5">
                @csrf
                <input type="hidden" name="id" value="{{ $setting->id ?? '' }}">

                <div class="grid gap-5 sm:grid-cols-3">
                    {{-- Jam Pembatas --}}
                    <div>
                        <label class="label" for="threshold_check_in">
                            <span class="font-semibold">Batas Jam Masuk</span>
                        </label>
                        <input 
                            type="time" 
                            id="threshold_check_in"
                            name="threshold_check_in" 
                            value="{{ old('threshold_check_in', $setting->threshold_check_in ? $setting->threshold_check_in->format('H:i') : '08:00') }}" 
                            required 
                            class="input text-lg font-mono"
                        >
                        <p class="mt-1 text-xs text-slate-500">Lewat dari jam ini = terlambat</p>
                        @error('threshold_check_in')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Lembur Tepat Waktu --}}
                    <div>
                        <label class="label" for="overtime_start_before">
                            <span class="font-semibold">Jam Mulai Lembur (Tepat Waktu)</span>
                        </label>
                        <input 
                            type="time" 
                            id="overtime_start_before"
                            name="overtime_start_before" 
                            value="{{ old('overtime_start_before', $setting->overtime_start_before ? $setting->overtime_start_before->format('H:i') : '17:01') }}" 
                            required 
                            class="input text-lg font-mono"
                        >
                        <p class="mt-1 text-xs text-slate-500">Jika masuk sebelum batas jam</p>
                        @error('overtime_start_before')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Lembur Terlambat --}}
                    <div>
                        <label class="label" for="overtime_start_after">
                            <span class="font-semibold">Jam Mulai Lembur (Terlambat)</span>
                        </label>
                        <input 
                            type="time" 
                            id="overtime_start_after"
                            name="overtime_start_after" 
                            value="{{ old('overtime_start_after', $setting->overtime_start_after ? $setting->overtime_start_after->format('H:i') : '17:20') }}" 
                            required 
                            class="input text-lg font-mono"
                        >
                        <p class="mt-1 text-xs text-slate-500">Jika masuk lewat dari batas jam</p>
                        @error('overtime_start_after')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Preview Contoh --}}
                <div class="bg-slate-50 rounded-lg p-4 border border-slate-200">
                    <p class="text-xs font-semibold text-slate-700 mb-2">Contoh perhitungan:</p>
                    <div class="grid sm:grid-cols-2 gap-3 text-sm">
                        <div class="flex items-start gap-2">
                            <span class="text-green-600 font-bold">✓</span>
                            <span class="text-slate-700">
                                <strong>Tepat Waktu:</strong> Masuk jam <strong>07:30</strong> → Lembur mulai <strong class="font-mono text-green-600">{{ old('overtime_start_before', $setting->overtime_start_before ? $setting->overtime_start_before->format('H:i') : '17:01') }}</strong>
                            </span>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="text-orange-600 font-bold">✗</span>
                            <span class="text-slate-700">
                                <strong>Terlambat:</strong> Masuk jam <strong>08:30</strong> → Lembur mulai <strong class="font-mono text-orange-600">{{ old('overtime_start_after', $setting->overtime_start_after ? $setting->overtime_start_after->format('H:i') : '17:20') }}</strong>
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Tombol Simpan --}}
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
