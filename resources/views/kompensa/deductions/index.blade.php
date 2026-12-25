<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Potongan Rutin</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        <a href="{{ route('kompensa.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali ke Kompensa</a>
        {{-- Lazy-load: halaman dibuka dulu, data potongan diambil via AJAX (lihat script di bawah). --}}
        <div id="deductions-list"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const listEl = document.getElementById('deductions-list');

        async function loadDeductions() {
            K.showLoading(listEl);
            try {
                const data = await K.fetchJson(@json(route('deductions.index')));
                const items = data.items || [];
                if (!items.length) { K.showEmpty(listEl, 'Belum ada potongan rutin.'); return; }
                listEl.innerHTML = '<div class="space-y-3">' + items.map((item) => {
                    const name = item.label || item.componentName || 'Potongan';
                    const last = item.lastCollectedPeriodCode ? ' · terakhir ' + item.lastCollectedPeriodCode : '';
                    let history = '';
                    if (item.history && item.history.length) {
                        history = '<div class="overflow-x-auto"><table class="table-modern">' +
                            '<thead><tr><th>Periode</th><th>Status</th><th class="text-right">Jumlah</th></tr></thead><tbody>' +
                            item.history.map((e) =>
                                '<tr><td class="whitespace-nowrap">' + K.esc(e.periodCode || '') + '</td>' +
                                '<td>' + K.esc(e.status || '') + '</td>' +
                                '<td class="text-right whitespace-nowrap">' + K.esc(K.rp(e.amount)) + '</td></tr>'
                            ).join('') +
                            '</tbody></table></div>';
                    }
                    return '<section class="card space-y-3 p-5">' +
                        '<div class="flex flex-wrap items-center gap-3">' +
                            '<span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-rose-50 text-xs font-bold text-rose-600">PR</span>' +
                            '<div class="min-w-0">' +
                                '<h3 class="font-semibold text-slate-900">' + K.esc(name) + '</h3>' +
                                '<p class="mt-0.5 text-xs text-slate-500">' + K.esc(K.rp(item.defaultAmount)) + '/periode · ' + K.esc(item.bookedCount ?? 0) + 'x terpotong' + K.esc(last) + '</p>' +
                            '</div>' +
                            '<span class="ml-auto shrink-0 text-sm font-bold text-slate-900">' + K.esc(K.rp(item.collectedTotal)) + '</span>' +
                        '</div>' + history + '</section>';
                }).join('') + '</div>';
            } catch (err) {
                K.showError(listEl, err, loadDeductions);
            }
        }

        loadDeductions();
    </script>
</x-app-layout>
