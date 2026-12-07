<x-app-layout>
    @php
        $schedule = $employee->workSchedule;
        $allowedBranches = $employee->allowedBranches()->map(fn ($b) => [
            'name' => $b->name,
            'lat' => (float) $b->latitude,
            'lng' => (float) $b->longitude,
            'radius' => (int) $b->radius_meter,
        ])->values();
        $bebasLokasi = (bool) $employee->bebas_lokasi;
        $in = $today?->check_in_at;
        $out = $today?->check_out_at;
    @endphp

    <div class="mx-auto max-w-md space-y-4" x-data="{ now: new Date(), init() { setInterval(() => this.now = new Date(), 1000) } }">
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
                <div><p class="text-xs text-slate-500">Lokasi terdeteksi</p><p id="branch-detect" class="font-medium text-slate-900">Mendeteksi lokasi…</p></div>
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
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Absen masuk</p>
                <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $in ? 'text-emerald-600' : 'text-slate-300' }}">{{ $in?->format('H:i') ?? '--:--' }}</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Absen pulang</p>
                <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $out ? 'text-indigo-600' : 'text-slate-300' }}">{{ $out?->format('H:i') ?? '--:--' }}</p>
            </div>
        </section>

        @if ($today?->approval_status === 'pending')
            <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span><b>Menunggu persetujuan HR.</b> {{ $today->approval_note }}</span></div>
        @endif

        {{-- Form absen --}}
        <form id="punch-form" method="POST" enctype="multipart/form-data" class="card space-y-4 p-5">
            @csrf
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            {{-- Kamera langsung: tidak ada pilihan unggah dari galeri --}}
            <div x-data="selfieCamera()" x-init="start()" class="space-y-3">
                <label class="label">Foto selfie</label>
                <div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-slate-900">
                    <video x-ref="video" x-show="!photo" autoplay playsinline muted class="h-full w-full object-cover -scale-x-100"></video>
                    <img x-show="photo" x-cloak :src="photo" alt="Foto selfie" class="h-full w-full object-cover">
                    <div x-show="starting" x-cloak class="absolute inset-0 grid place-items-center text-sm text-white">Menyiapkan kamera…</div>
                    <div x-show="error" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center text-sm text-white" x-text="error"></div>
                </div>
                <button type="button" x-show="!photo" x-cloak @click="capture()" :disabled="!ready" class="btn-primary w-full !py-3 disabled:opacity-40">
                    <x-icon name="camera" class="h-5 w-5" /> Ambil foto
                </button>
                <button type="button" x-show="photo" x-cloak @click="retake()" class="btn-secondary w-full !py-3">Ambil ulang</button>
                <input type="file" name="photo" id="photo" accept="image/jpeg" class="hidden" x-ref="input">
                <p class="hint">Foto hanya bisa diambil langsung dari kamera.</p>
            </div>

            <div id="gps-box" class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                <span id="gps-dot" class="h-2.5 w-2.5 shrink-0 animate-pulse rounded-full bg-amber-400"></span>
                <p id="gps-status" class="flex-1">Mengambil lokasi GPS…</p>
                <button type="button" id="gps-refresh" class="shrink-0 rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-slate-200 hover:bg-slate-50 disabled:opacity-50">Refresh lokasi</button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="submit" formaction="{{ route('absen.check-in') }}" @disabled($in || $out)
                    class="punch-btn btn-primary !py-3.5 !text-base">Work On</button>
                <button type="submit" formaction="{{ route('absen.check-out') }}" @disabled($out)
                    class="punch-btn btn-dark !py-3.5 !text-base">Work Off</button>
            </div>
        </form>
    </div>

    <script>
        /* Kamera langsung dari browser (getUserMedia). Hasil jepretan dimasukkan ke input file tersembunyi. */
        function selfieCamera() {
            return {
                stream: null,
                photo: null,
                ready: false,
                starting: false,
                error: null,

                async start() {
                    this.error = null;
                    this.starting = true;
                    this.ready = false;
                    try {
                        this.stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 1280 } },
                            audio: false,
                        });
                        this.$refs.video.srcObject = this.stream;
                        await this.$refs.video.play();
                        this.ready = true;
                    } catch (e) {
                        this.error = 'Izinkan akses kamera untuk mengambil foto absensi. Pastikan situs dibuka lewat HTTPS.';
                    } finally {
                        this.starting = false;
                    }
                },

                capture() {
                    const v = this.$refs.video;
                    if (!v.videoWidth) return;
                    const scale = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(v.videoWidth * scale);
                    canvas.height = Math.round(v.videoHeight * scale);
                    const ctx = canvas.getContext('2d');
                    ctx.translate(canvas.width, 0); // sesuai tampilan cermin
                    ctx.scale(-1, 1);
                    ctx.drawImage(v, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob((blob) => {
                        const dt = new DataTransfer();
                        dt.items.add(new File([blob], 'selfie.jpg', { type: 'image/jpeg' }));
                        this.$refs.input.files = dt.files;
                        this.photo = URL.createObjectURL(blob);
                        this.stop();
                    }, 'image/jpeg', 0.85);
                },

                retake() {
                    this.photo = null;
                    this.$refs.input.value = '';
                    this.start();
                },

                stop() {
                    this.stream?.getTracks().forEach(t => t.stop());
                    this.stream = null;
                    this.ready = false;
                },
            };
        }

        (function () {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const photoInput = document.getElementById('photo');
            const status = document.getElementById('gps-status');
            const dot = document.getElementById('gps-dot');
            const box = document.getElementById('gps-box');
            const form = document.getElementById('punch-form');

            function setState(kind, text) {
                status.textContent = text;
                const tone = {
                    ok: ['bg-emerald-500', 'bg-emerald-50 text-emerald-800'],
                    err: ['bg-rose-500', 'bg-rose-50 text-rose-800'],
                    wait: ['bg-amber-400', 'bg-amber-50 text-amber-800'],
                }[kind];
                dot.className = 'h-2.5 w-2.5 shrink-0 rounded-full ' + tone[0];
                box.className = 'flex items-center gap-3 rounded-xl px-4 py-3 text-sm ' + tone[1];
            }

            if (!navigator.geolocation) {
                setState('err', 'Browser tidak mendukung GPS.');
                return;
            }

            // Cabang yang boleh dipakai karyawan ini (sudah difilter server)
            const allowed = @json($allowedBranches);
            const detect = document.getElementById('branch-detect');

            function distanceM(lat1, lng1, lat2, lng2) {
                const R = 6371000, toRad = (d) => d * Math.PI / 180;
                const dLat = toRad(lat2 - lat1), dLng = toRad(lng2 - lng1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
                return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }

            function showBranch(lat, lng) {
                if (@json($bebasLokasi)) {
                    detect.textContent = 'Bebas lokasi: bisa absen di mana saja';
                    detect.className = 'font-medium text-slate-900';
                    return;
                }
                let best = null;
                for (const b of allowed) {
                    const d = distanceM(lat, lng, b.lat, b.lng);
                    if (d <= b.radius && (!best || d < best.d)) best = { name: b.name, d };
                }
                detect.textContent = best
                    ? best.name + ' · ' + Math.round(best.d) + ' m'
                    : 'Tidak terdeteksi di cabang mana pun';
                detect.className = 'font-medium ' + (best ? 'text-slate-900' : 'text-rose-600');
            }

            // Membaca GPS. Dipanggil saat halaman dibuka dan saat tombol "Refresh lokasi" ditekan.
            const refreshBtn = document.getElementById('gps-refresh');
            function locate() {
                refreshBtn.disabled = true;
                setState('wait', 'Mencari lokasi…');
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        latInput.value = pos.coords.latitude;
                        lngInput.value = pos.coords.longitude;
                        showBranch(pos.coords.latitude, pos.coords.longitude);
                        setState('ok', 'Lokasi terbaca (akurasi ±' + Math.round(pos.coords.accuracy) + ' m).');
                        refreshBtn.disabled = false;
                    },
                    (err) => {
                        detect.textContent = 'Lokasi belum terbaca';
                        detect.className = 'font-medium text-rose-600';
                        setState('err', err.code === 1 ? 'Izinkan akses lokasi untuk melanjutkan, lalu tekan Refresh lokasi.' : 'Aktifkan GPS untuk melanjutkan absensi, lalu tekan Refresh lokasi.');
                        refreshBtn.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            }
            refreshBtn.addEventListener('click', locate);
            locate();

            form.addEventListener('submit', (e) => {
                if (!photoInput.files.length) {
                    e.preventDefault();
                    setState('err', 'Ambil foto selfie dulu dengan kamera.');
                    return;
                }
                if (!latInput.value || !lngInput.value) {
                    e.preventDefault();
                    setState('err', 'Lokasi GPS belum terbaca. Tunggu atau izinkan akses lokasi lalu coba lagi.');
                }
            });
        })();
    </script>
</x-app-layout>
