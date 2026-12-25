<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Detail Slip Gaji</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        <a href="{{ route('payslips.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali</a>
        {{-- Lazy-load: detail diambil via AJAX (lihat script di bawah). --}}
        <div id="payslip-detail"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const el = document.getElementById('payslip-detail');
        const indexUrl = @json(route('payslips.index'));

        async function loadPayslip() {
            K.showLoading(el);
            try {
                const data = await K.fetchJson(window.location.pathname);
                const p = data.payslip || {};
                const pdf = p.id ? '<a href="' + K.esc(indexUrl) + '/' + encodeURIComponent(p.id) + '/pdf" class="btn-primary btn-sm ml-auto">Download PDF</a>' : '';
                const items = (p.items && p.items.length)
                    ? '<section class="card overflow-x-auto p-5"><h3 class="mb-3 font-semibold text-slate-900">Rincian</h3>' +
                      '<table class="table-modern"><thead><tr><th>Komponen</th><th class="text-right">Jumlah</th></tr></thead><tbody>' +
                      p.items.map((it) =>
                          '<tr><td>' + K.esc(it.componentName || it.componentCode || '') + '</td>' +
                          '<td class="text-right whitespace-nowrap">' + K.esc(K.rp(it.amount)) + '</td></tr>'
                      ).join('') + '</tbody></table></section>'
                    : '';
                el.innerHTML =
                    '<section class="card space-y-4 p-5">' +
                        '<div class="flex flex-wrap items-center gap-3">' +
                            '<span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600">SG</span>' +
                            '<div class="min-w-0">' +
                                '<h3 class="font-semibold text-slate-900">' + K.esc(p.periodName || p.periodCode || 'Slip Gaji') + '</h3>' +
                                '<p class="mt-0.5 text-xs text-slate-500">' + K.esc(p.payslipNumber || '') + ' · ' + K.esc(p.scheduledPaymentDate || '') + '</p>' +
                            '</div>' + pdf +
                        '</div>' +
                        '<div class="grid grid-cols-3 gap-3 rounded-xl bg-indigo-50 p-4 text-center">' +
                            '<div><p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-400">Gaji Kotor</p><p class="mt-0.5 text-sm font-bold text-slate-900">' + K.esc(K.rp(p.grossWages)) + '</p></div>' +
                            '<div><p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-400">Potongan</p><p class="mt-0.5 text-sm font-bold text-slate-900">' + K.esc(K.rp(p.totalDeductions)) + '</p></div>' +
                            '<div><p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-400">Gaji Bersih</p><p class="mt-0.5 text-base font-extrabold text-indigo-700">' + K.esc(K.rp(p.netPay)) + '</p></div>' +
                        '</div>' +
                    '</section>' + items;
            } catch (err) {
                K.showError(el, err, loadPayslip);
            }
        }

        loadPayslip();
    </script>
</x-app-layout>
