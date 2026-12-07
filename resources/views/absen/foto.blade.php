<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Foto {{ $label }}</h2>
    </x-slot>

    <div class="mx-auto max-w-md space-y-4" x-data="selfieShot()" x-init="start()">
        <form id="photo-form" method="POST" action="{{ route($action) }}" enctype="multipart/form-data" class="card space-y-4 p-5">
            @csrf
            <input type="hidden" name="latitude" value="{{ $latitude }}">
            <input type="hidden" name="longitude" value="{{ $longitude }}">
            <input type="file" name="photo" accept="image/jpeg" class="hidden" x-ref="input">

            <div class="relative aspect-square overflow-hidden rounded-2xl bg-slate-900">
                <video x-ref="video" autoplay playsinline muted class="h-full w-full object-cover" style="transform: scaleX(-1)"></video>
                <div x-show="!ready && !error" class="absolute inset-0 flex items-center justify-center text-sm text-slate-300">Membuka kamera…</div>
            </div>

            <p x-show="error" x-text="error" x-cloak class="alert-warning"></p>

            <p class="hint text-center">Ketuk tombol untuk mengambil foto. Foto langsung dikirim dan Anda kembali ke Home.</p>
            <button type="button" @click="capture()" :disabled="!ready || busy"
                class="btn-primary w-full !py-3.5 !text-base disabled:opacity-50">
                <span x-text="busy ? 'Mengirim…' : 'Ambil foto & kirim'">Ambil foto &amp; kirim</span>
            </button>
        </form>

        <a href="{{ route('home') }}" class="block text-center text-sm font-semibold text-slate-600">Batal, kembali ke Home</a>
    </div>

    <script>
        function selfieShot() {
            return {
                stream: null,
                ready: false,
                busy: false,
                error: null,

                async start() {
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
                    }
                },

                capture() {
                    const v = this.$refs.video;
                    if (!v.videoWidth) return;
                    this.busy = true;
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
                        this.stream?.getTracks().forEach(t => t.stop());
                        document.getElementById('photo-form').submit();
                    }, 'image/jpeg', 0.85);
                },
            };
        }
    </script>
</x-app-layout>
