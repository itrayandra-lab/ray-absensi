<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Slip Gaji</h2>
            <form id="period-form" method="GET" class="flex items-center gap-2">
                <input id="period-input" type="month" name="period" value="{{ $period }}" class="input !w-auto">
                <button class="btn-secondary btn-sm">Filter</button>
            </form>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        <a href="{{ route('kompensa.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali ke Kompensa</a>
        {{-- Lazy-load: halaman dibuka dulu, data slip diambil via AJAX (lihat script di bawah). --}}
        <div id="payslips-list"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const listEl = document.getElementById('payslips-list');
        const baseUrl = @json(route('payslips.index'));

        async function loadPayslips() {
            const period = document.getElementById('period-input').value;
            const url = period ? baseUrl + '?period=' + encodeURIComponent(period) : baseUrl;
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

        document.getElementById('period-form').addEventListener('submit', (e) => { e.preventDefault(); loadPayslips(); });
        loadPayslips();
    </script>
</x-app-layout>
