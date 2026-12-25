<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Slip Gaji</h2>
            {{-- Pemilih periode custom: tombol nama bulan -> panel 12 bulan + ganti tahun. Default: bulan ini. --}}
            <div class="relative" id="period-picker">
                <button type="button" id="period-btn" class="btn-secondary btn-sm inline-flex items-center gap-2" aria-haspopup="true" aria-expanded="false">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
                    <span id="period-label">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $period)->locale('id')->translatedFormat('F Y') }}</span>
                    <span aria-hidden="true">▾</span>
                </button>
                <input type="hidden" id="period-input" name="period" value="{{ $period }}">
                <div id="period-panel" class="card absolute right-0 z-30 mt-2 hidden w-64 p-3 shadow-lg">
                    <div class="mb-2 flex items-center justify-between">
                        <button type="button" id="period-prev-year" class="btn-secondary btn-sm !px-2" aria-label="Tahun sebelumnya">&larr;</button>
                        <span id="period-year" class="text-sm font-bold text-slate-900"></span>
                        <button type="button" id="period-next-year" class="btn-secondary btn-sm !px-2" aria-label="Tahun berikutnya">&rarr;</button>
                    </div>
                    <div id="period-months" class="grid grid-cols-3 gap-1"></div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        {{-- Lazy-load: halaman dibuka dulu, data slip diambil via AJAX (lihat script di bawah). --}}
        <div id="payslips-list"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const listEl = document.getElementById('payslips-list');
        const baseUrl = @json(route('payslips.index'));
        const MONTHS = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const MONTHS_SHORT = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        const nowDate = new Date();
        let selectedPeriod = @json($period ?? '') || (nowDate.getFullYear() + '-' + String(nowDate.getMonth() + 1).padStart(2, '0'));
        let panelYear = parseInt(selectedPeriod.slice(0, 4), 10);
        const panel = document.getElementById('period-panel');
        const btn = document.getElementById('period-btn');

        function periodLabel() {
            const [y, m] = selectedPeriod.split('-').map(Number);
            return MONTHS[m - 1] + ' ' + y;
        }

        function renderPicker() {
            document.getElementById('period-label').textContent = periodLabel();
            document.getElementById('period-input').value = selectedPeriod;
            document.getElementById('period-year').textContent = panelYear;
            document.getElementById('period-months').innerHTML = MONTHS_SHORT.map((name, i) => {
                const value = panelYear + '-' + String(i + 1).padStart(2, '0');
                const active = value === selectedPeriod;
                return '<button type="button" data-period="' + value + '" class="rounded-lg px-2 py-2 text-sm ' +
                    (active ? 'bg-indigo-600 font-bold text-white' : 'text-slate-700 hover:bg-indigo-50') + '">' + name + '</button>';
            }).join('');
            document.querySelectorAll('#period-months [data-period]').forEach((b) =>
                b.addEventListener('click', () => { selectedPeriod = b.dataset.period; togglePanel(false); renderPicker(); loadPayslips(); }));
        }

        function togglePanel(open) {
            const show = open !== undefined ? open : panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !show);
            btn.setAttribute('aria-expanded', show ? 'true' : 'false');
        }

        btn.addEventListener('click', (e) => { e.stopPropagation(); togglePanel(); });
        panel.addEventListener('click', (e) => e.stopPropagation());
        document.addEventListener('click', () => togglePanel(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') togglePanel(false); });
        document.getElementById('period-prev-year').addEventListener('click', () => { panelYear--; renderPicker(); });
        document.getElementById('period-next-year').addEventListener('click', () => { panelYear++; renderPicker(); });
        async function loadPayslips() {
            const url = baseUrl + '?period=' + encodeURIComponent(selectedPeriod);
            K.showLoading(listEl);
            try {
                const data = await K.fetchJson(url);
                const payslips = data.payslips || [];
                if (!payslips.length) { K.showEmpty(listEl, 'Belum ada slip gaji.'); return; }
                listEl.innerHTML = '<div class="grid grid-cols-2 gap-3">' + payslips.map((p) =>
                    '<a href="' + K.esc(baseUrl) + '/' + encodeURIComponent(p.id) + '" class="card flex flex-col p-4 text-left transition hover:shadow-md active:scale-95">' +
                        '<span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600">SG</span>' +
                        '<span class="block font-semibold text-slate-900">' + K.esc(p.periodName || p.periodCode || 'Slip Gaji') + '</span>' +
                        '<span class="mt-0.5 block text-xs text-slate-500">' + K.esc(p.payslipNumber || '') + '</span>' +
                        '<span class="mt-2 text-lg font-extrabold text-slate-900">' + K.esc(K.rp(p.netPay)) + '</span>' +
                        '<span class="link mt-auto inline-flex items-center gap-1 pt-2 text-xs">Lihat detail</span>' +
                    '</a>'
                ).join('') + '</div>';
            } catch (err) {
                K.showError(listEl, err, loadPayslips);
            }
        }

        renderPicker();
        loadPayslips();
    </script>
</x-app-layout>
