<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Cek lokasi {{ $label }}</h2>
    </x-slot>

    <div class="mx-auto max-w-md space-y-4">
        <div class="card space-y-4 p-6 text-center">
            <div id="loc-spinner" class="mx-auto h-12 w-12 animate-spin rounded-full border-4 border-indigo-100 border-t-indigo-600"></div>
            <p id="loc-status" class="text-sm text-slate-700">Mengambil lokasi GPS…</p>
            <p class="hint">Halaman ini otomatis lanjut ke foto kalau lokasi Anda sesuai cabang absen.</p>
        </div>

        <form id="verify-form" method="POST" action="{{ route('absen.lokasi.verify', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="latitude" id="verify-lat">
            <input type="hidden" name="longitude" id="verify-lng">
        </form>
    </div>

    <script>
        (function () {
            const status = document.getElementById('loc-status');
            const spinner = document.getElementById('loc-spinner');
            const form = document.getElementById('verify-form');
            const gagalUrl = @json(route('absen.lokasi.gagal', ['jenis' => $jenis]));

            if (!navigator.geolocation) {
                location.replace(gagalUrl + '&alasan=gps');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    status.textContent = 'Memeriksa lokasi…';
                    document.getElementById('verify-lat').value = pos.coords.latitude;
                    document.getElementById('verify-lng').value = pos.coords.longitude;
                    form.submit();
                },
                () => {
                    spinner.classList.add('hidden');
                    location.replace(gagalUrl + '&alasan=gps');
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        })();
    </script>
</x-app-layout>
