<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Detail Pinjaman</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        <a href="{{ route('loans.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali</a>
        {{-- Lazy-load: detail diambil via AJAX (lihat script di bawah). View saja, tidak ada aksi tulis (create/cancel) dari sini. --}}
        <div id="loan-detail"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const el = document.getElementById('loan-detail');

        async function loadLoan() {
            K.showLoading(el);
            try {
                const data = await K.fetchJson(window.location.pathname);
                const l = data.loan || {};
                const b = (l.balance && typeof l.balance === 'object') ? l.balance : {};
                const balance = b.remainingDue ?? b.remainingPrincipal ?? b.total ?? (typeof l.balance === 'number' || typeof l.balance === 'string' ? l.balance : null);
                const rate = parseFloat(l.interestRate);
                const rateText = isNaN(rate) ? '—' : rate.toLocaleString('id-ID', {maximumFractionDigits: 2}) + '%';
                const instLabel = (s) => ({PAID: 'Terbayar', PLANNED: 'Belum dibayar'}[s] || s || '—');
                let schedule = '';
                if (l.installments && l.installments.length) {
                    // Pembayaran nyata dari API (installments) sebagai kartu per cicilan: rapi di semua lebar layar.
                    const pill = (s) => s === 'PAID'
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'bg-slate-100 text-slate-600';
                    schedule = '<section class="card p-5"><h3 class="mb-3 font-semibold text-slate-900">Jadwal & Pembayaran</h3><div class="space-y-3">' +
                      l.installments.map((pmt, i) =>
                          '<div class="rounded-xl bg-slate-50 p-4">' +
                              '<div class="flex items-center justify-between gap-3">' +
                                  '<div><p class="font-semibold text-slate-900">' + K.esc(K.dateId(pmt.paymentDate) || '—') + '</p>' +
                                  '<p class="text-xs text-slate-500">Cicilan ke-' + K.esc(pmt.sequence ?? (i + 1)) + '</p></div>' +
                                  '<span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold ' + pill(pmt.status) + '">' + K.esc(instLabel(pmt.status)) + '</span>' +
                              '</div>' +
                              '<dl class="mt-3 grid grid-cols-3 gap-2 text-sm">' +
                                  '<div><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pokok</dt><dd class="mt-0.5 font-bold text-slate-900">' + K.esc(K.rp(pmt.principal)) + '</dd></div>' +
                                  '<div><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Bunga</dt><dd class="mt-0.5 font-bold text-slate-900">' + K.esc(K.rp(pmt.interest)) + '</dd></div>' +
                                  '<div><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Dibayar</dt><dd class="mt-0.5 font-bold text-slate-900">' + K.esc(pmt.paidAmount != null ? K.rp(pmt.paidAmount) : '—') + '</dd></div>' +
                              '</dl>' +
                          '</div>'
                      ).join('') + '</div></section>';
                } else if (l.schedule && l.schedule.length) {
                    schedule = '<section class="card p-5"><h3 class="mb-3 font-semibold text-slate-900">Jadwal Cicilan</h3><div class="space-y-3">' +
                      l.schedule.map((pmt, i) =>
                          '<div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-4">' +
                              '<div><p class="font-semibold text-slate-900">' + K.esc(K.dateId(pmt.paymentDate) || '—') + '</p>' +
                              '<p class="text-xs text-slate-500">Cicilan ke-' + (i + 1) + '</p></div>' +
                              '<div class="text-right text-sm"><p class="font-bold text-slate-900">' + K.esc(K.rp(pmt.principal)) + '</p>' +
                              '<p class="text-xs text-slate-500">Pokok · Bunga ' + K.esc(K.rp(pmt.interest)) + '</p></div>' +
                          '</div>'
                      ).join('') + '</div></section>';
                }
                el.innerHTML =
                    '<section class="card space-y-4 p-5">' +
                        '<div class="flex flex-wrap items-center gap-3">' +
                            '<span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-bold text-emerald-600">PJ</span>' +
                            '<div class="min-w-0">' +
                                '<h3 class="font-semibold text-slate-900">' + K.esc(l.loanName || 'Pinjaman') + '</h3>' +
                                '<p class="mt-0.5 text-xs text-slate-500">' + K.esc(K.statusLabel(l.status)) + ' · mulai ' + K.esc(K.dateId(l.effectiveDate) || '—') + (K.loanDateLabel(l) && l.status !== 'DISBURSED' ? '<br>' + K.esc(K.statusLabel(l.status)) + ': ' + K.esc(K.loanDateLabel(l)) : '') + '</p>' +
                            '</div>' +
                            '<span class="ml-auto shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-sm font-bold text-emerald-700">' + K.esc(K.rp(l.amount)) + '</span>' +
                        '</div>' +
                        (l.description ? '<p class="whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm text-slate-800">' + K.esc(l.description) + '</p>' : '') +
                        (l.statusNote ? '<p class="text-sm text-slate-600">' + K.esc(l.statusNote) + '</p>' : '') +
                        '<dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">' +
                            '<div class="rounded-xl bg-slate-50 p-3 text-center"><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Cicilan</dt><dd class="mt-0.5 font-bold">' + K.esc(l.installmentCount ?? '—') + 'x</dd></div>' +
                            '<div class="rounded-xl bg-slate-50 p-3 text-center"><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Bunga</dt><dd class="mt-0.5 font-bold">' + K.esc(rateText) + '</dd></div>' +
                            '<div class="rounded-xl bg-slate-50 p-3 text-center"><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Bunga</dt><dd class="mt-0.5 font-bold">' + K.esc(K.rp(l.flatInterestTotal)) + '</dd></div>' +
                            '<div class="rounded-xl bg-slate-50 p-3 text-center"><dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sisa</dt><dd class="mt-0.5 font-bold">' + K.esc(K.rp(balance)) + '</dd></div>' +
                        '</dl>' +
                    '</section>' + schedule;
            } catch (err) {
                K.showError(el, err, loadLoan);
            }
        }

        loadLoan();
    </script>
</x-app-layout>
