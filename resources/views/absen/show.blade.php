<x-app-layout>
    @php
        $schedule = $employee->workSchedule;
        $branch = $employee->branch;
        $in = $today?->check_in_at;
        $out = $today?->check_out_at;
    @endphp

    <div class="mx-auto max-w-md space-y-4" x-data="{ now: new Date(), preview: null, init() { setInterval(() => this.now = new Date(), 1000) } }">
        @if (session('status'))
            <div class="alert-success"><x-icon name="check" class="h-5 w-5 shrink-0 mt-px" /><span>{{ session('status') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="alert-error">
                <x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" />
                <div>@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            </div>
        @endif

        {{-- Jam & identitas --}}
        <section class="rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-700 p-6 text-center text-white shadow-lg shadow-indigo-600/20">
            <p class="text-sm text-indigo-100" x-text="now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })">{{ now()->translatedFormat('l, d F Y') }}</p>
            <p class="mt-1 font-mono text-5xl font-bold tabular-nums tracking-tight"
                x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':')">{{ now()->format('H:i:s') }}</p>
            <div class="mt-4 border-t border-white/20 pt-4">
                <p class="font-semibold">{{ $employee->name }}</p>
                <p class="text-xs text-indigo-100">{{ $employee->employee_code }}</p>
            </div>
        </section>

        {{-- Info jadwal --}}
        <section class="card divide-y divide-slate-100 text-sm">
            <div class="flex items-center gap-3 p-4">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-600"><x-icon name="pin" class="h-5 w-5" /></span>
                <div><p class="text-xs text-slate-500">Lokasi absen</p><p class="font-medium text-slate-900">{{ $branch->name }} <span class="font-normal text-slate-500">· radius {{ $branch->radius_meter }} m</span></p></div>
            </div>
            <div class="flex items-center gap-3 p-4">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-teal-50 text-teal-600"><x-icon name="calendar" class="h-5 w-5" /></span>
                <div><p class="text-xs text-slate-500">Jadwal</p><p class="font-medium text-slate-900">{{ $schedule->name }} <span class="font-normal text-slate-500">· {{ $schedule->summary() }}</span></p>
                    @php $todayRule = $schedule->dayRule(now()->dayOfWeekIso); @endphp
                    <p class="text-xs text-slate-500">Hari ini: {{ $todayRule ? substr($todayRule->start_time, 0, 5).'–'.substr($todayRule->end_time, 0, 5) : 'libur' }}</p></div>
            </div>
        </section>

        {{-- Status hari ini --}}
        <section class="grid grid-cols-2 gap-3">
            <div class="card p-4 text-center">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Check-in</p>
                <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $in ? 'text-emerald-600' : 'text-slate-300' }}">{{ $in?->format('H:i') ?? '--:--' }}</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Check-out</p>
                <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $out ? 'text-indigo-600' : 'text-slate-300' }}">{{ $out?->format('H:i') ?? '--:--' }}</p>
            </div>
        </section>

        @if ($today?->approval_status === 'pending')
            <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span><b>Menunggu review HR.</b> {{ $today->approval_note }}</span></div>
        @endif

        {{-- Form absen --}}
        <form id="punch-form" method="POST" enctype="multipart/form-data" class="card space-y-4 p-5">
            @csrf
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <div>
                <label class="label">Foto selfie</label>
                <label for="photo" class="group relative flex h-48 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 text-slate-500 transition hover:border-indigo-400 hover:bg-indigo-50/50">
                    <img x-show="preview" x-cloak :src="preview" alt="Pratinjau selfie" class="absolute inset-0 h-full w-full object-cover">
                    <span x-show="!preview" class="flex flex-col items-center gap-2 text-center">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-white text-indigo-600 shadow-sm"><x-icon name="camera" class="h-6 w-6" /></span>
                        <span class="text-sm font-medium text-slate-700">Ketuk untuk ambil selfie</span>
                        <span class="text-xs">Foto langsung dari kamera depan</span>
                    </span>
                    <input type="file" name="photo" id="photo" accept="image/*" capture="user" required class="sr-only"
                        @change="compressSelfie($event.target).then(f => preview = f ? URL.createObjectURL(f) : null)">
                </label>
                <p class="hint" x-show="preview" x-cloak>Ketuk foto untuk mengambil ulang.</p>
            </div>

            <div id="gps-box" class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                <span id="gps-dot" class="h-2.5 w-2.5 shrink-0 animate-pulse rounded-full bg-amber-400"></span>
                <p id="gps-status">Mengambil lokasi GPS…</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="submit" formaction="{{ route('absen.check-in') }}" @disabled($in)
                    class="punch-btn btn-primary !py-3.5 !text-base">Check-in</button>
                <button type="submit" formaction="{{ route('absen.check-out') }}" @disabled(! $in || $out)
                    class="punch-btn btn-dark !py-3.5 !text-base">Check-out</button>
            </div>
        </form>
    </div>

    <script>
        /* Kecilkan foto kamera (bisa 5-10 MB) ke ~1280px JPEG agar upload cepat dan tidak ditolak server. */
        async function compressSelfie(input) {
            const file = input.files[0];
            if (!file || !file.type.startsWith('image/')) return file;
            try {
                const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const scale = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bmp.width * scale);
                canvas.height = Math.round(bmp.height * scale);
                canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.82));
                if (!blob) return file;
                const out = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(out);
                input.files = dt.files;
                return out;
            } catch (e) {
                return file;
            }
        }

        (function () {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const status = document.getElementById('gps-status');
            const dot = document.getElementById('gps-dot');
            const box = document.getElementById('gps-box');
            const form = document.getElementById('punch-form');

            function setState(kind, text) {
                status.textContent = text;
                const tone = { ok: ['bg-emerald-500', 'bg-emerald-50 text-emerald-800'], err: ['bg-rose-500', 'bg-rose-50 text-rose-800'] }[kind];
                dot.className = 'h-2.5 w-2.5 shrink-0 rounded-full ' + tone[0];
                box.className = 'flex items-center gap-3 rounded-xl px-4 py-3 text-sm ' + tone[1];
            }

            if (!navigator.geolocation) {
                setState('err', 'Browser tidak mendukung GPS.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    latInput.value = pos.coords.latitude;
                    lngInput.value = pos.coords.longitude;
                    setState('ok', 'Lokasi terbaca (akurasi ±' + Math.round(pos.coords.accuracy) + ' m).');
                },
                (err) => setState('err', 'Lokasi tidak terbaca: ' + err.message + '. Izinkan akses lokasi di browser.'),
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );

            form.addEventListener('submit', (e) => {
                if (!latInput.value || !lngInput.value) {
                    e.preventDefault();
                    setState('err', 'Lokasi GPS belum terbaca. Tunggu atau izinkan akses lokasi lalu coba lagi.');
                }
            });
        })();
    </script>
</x-app-layout>
