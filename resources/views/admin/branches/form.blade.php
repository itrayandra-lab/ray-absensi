<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $branch->exists ? 'Edit Cabang' : 'Tambah Cabang' }}</h2>
    </x-slot>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div>
        <div class="max-w-3xl">
            <form method="POST" action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}"
                class="card p-5 sm:p-6 space-y-5">
                @csrf
                @if ($branch->exists) @method('PUT') @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Perusahaan yang bisa absen di cabang ini</label>
                        <p class="hint mb-2">Karyawan dari perusahaan yang dipilih boleh absen di lokasi ini, tanpa perlu diizinkan satu per satu.</p>
                        @php $selectedCompanies = array_map('intval', old('company_ids', $branch->companies->pluck('id')->all())); @endphp
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($companies as $company)
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                    <input type="checkbox" name="company_ids[]" value="{{ $company->id }}" @checked(in_array($company->id, $selectedCompanies))
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>{{ $company->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="label">Nama cabang / titik lokasi</label>
                        <input name="name" value="{{ old('name', $branch->name) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Radius absen (meter)</label>
                        <input type="number" id="radius" name="radius_meter" min="10" max="5000"
                            value="{{ old('radius_meter', $branch->radius_meter) }}" required class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Alamat</label>
                        <input name="address" value="{{ old('address', $branch->address) }}" class="input">
                    </div>
                </div>

                <div>
                    <p class="text-sm text-slate-600 mb-2">Klik peta untuk menentukan titik pusat cabang, atau geser penanda. Lingkaran menunjukkan radius absen.</p>
                    <div id="map" class="w-full h-96 rounded-md border"></div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Latitude</label>
                        <input id="lat" name="latitude" value="{{ old('latitude', $branch->latitude ?? -6.2) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Longitude</label>
                        <input id="lng" name="longitude" value="{{ old('longitude', $branch->longitude ?? 106.8) }}" required class="input">
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn-primary">Simpan</button>
                    <a href="{{ route('admin.branches.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const latEl = document.getElementById('lat');
            const lngEl = document.getElementById('lng');
            const radiusEl = document.getElementById('radius');

            const start = [parseFloat(latEl.value), parseFloat(lngEl.value)];
            const map = L.map('map').setView(start, 17);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);

            const marker = L.marker(start, { draggable: true }).addTo(map);
            const circle = L.circle(start, { radius: parseFloat(radiusEl.value) || 100 }).addTo(map);

            function setPoint(latlng) {
                marker.setLatLng(latlng);
                circle.setLatLng(latlng);
                latEl.value = latlng.lat.toFixed(7);
                lngEl.value = latlng.lng.toFixed(7);
            }

            map.on('click', (e) => setPoint(e.latlng));
            marker.on('dragend', () => setPoint(marker.getLatLng()));

            radiusEl.addEventListener('input', () => {
                const r = parseFloat(radiusEl.value);
                if (r > 0) circle.setRadius(r);
            });
            [latEl, lngEl].forEach(el => el.addEventListener('change', () => {
                const latlng = L.latLng(parseFloat(latEl.value), parseFloat(lngEl.value));
                if (!isNaN(latlng.lat) && !isNaN(latlng.lng)) {
                    marker.setLatLng(latlng);
                    circle.setLatLng(latlng);
                    map.panTo(latlng);
                }
            }));
        })();
    </script>
</x-app-layout>
