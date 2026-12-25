<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Pinjaman</h2>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4 pb-6">
        @include('admin.partials.flash')
        <a href="{{ route('kompensa.index') }}" class="btn-secondary btn-sm inline-flex">&larr; Kembali ke Kompensa</a>
        {{-- Lazy-load: halaman dibuka dulu, data pinjaman diambil via AJAX (lihat script di bawah). View saja, tidak ada pengajuan dari sini. --}}
        <div id="loans-list"></div>
    </div>

    @include('kompensa.partials.kompensa-ajax')
    <script>
        const K = window.KompensaAjax;
        const listEl = document.getElementById('loans-list');
        const baseUrl = @json(route('loans.index'));

        async function loadLoans() {
            K.showLoading(listEl);
            try {
                const data = await K.fetchJson(baseUrl);
                const loans = data.loans || [];
                if (!loans.length) { K.showEmpty(listEl, 'Belum ada pinjaman.'); return; }
                listEl.innerHTML = '<div class="grid grid-cols-2 gap-3">' + loans.map((l) =>
                    '<a href="' + K.esc(baseUrl) + '/' + encodeURIComponent(l.loanRef) + '" class="card flex flex-col p-4 text-left transition hover:shadow-md active:scale-95">' +
                        '<span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-xs font-bold text-emerald-600">PJ</span>' +
                        '<span class="block font-semibold text-slate-900">' + K.esc(l.loanName || 'Pinjaman') + '</span>' +
                        '<span class="mt-0.5 block text-xs text-slate-500">' + K.esc(K.statusLabel(l.status)) + (K.loanDateLabel(l) ? ' · ' + K.esc(K.loanDateLabel(l)) : '') + ' · ' + K.esc(l.installmentCount ?? '') + 'x cicilan</span>' +
                        '<span class="mt-2 text-lg font-extrabold text-slate-900">' + K.esc(K.rp(l.amount)) + '</span>' +
                        '<span class="link mt-auto inline-flex items-center gap-1 pt-2 text-xs">Lihat detail</span>' +
                    '</a>'
                ).join('') + '</div>';
            } catch (err) {
                K.showError(listEl, err, loadLoans);
            }
        }

        loadLoans();
    </script>
</x-app-layout>
