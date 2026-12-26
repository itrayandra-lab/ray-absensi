{{-- Helper bersama halaman Kompensa: lazy-load via AJAX dengan loading & error+retry. --}}
<script>
window.KompensaAjax = {
    esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[c]));
    },
    rp(v) {
        if (v === null || v === '' || v === undefined) return '—';
        const n = Number(v);
        return isNaN(n) ? '—' : 'Rp ' + n.toLocaleString('id-ID');
    },
    // Terjemahan status lifecycle pinjaman Kompensa ke Bahasa Indonesia.
    statusLabel(status) {
        const map = {
            DRAFT: 'Draf',
            REQUESTED: 'Pengajuan',
            APPROVED: 'Disetujui',
            REJECTED: 'Ditolak',
            DISBURSED: 'Dicairkan',
            ACTIVE: 'Aktif',
            PAID_OFF: 'Lunas',
            CANCELLED: 'Dibatalkan',
        };
        return map[status] || status || '';
    },
    // Format tanggal (YYYY-MM-DD atau ISO datetime) ke Bahasa Indonesia, mis. "15 Desember 2026".
    dateId(v) {
        if (!v) return '';
        const m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (m && String(v).length === 10) {
            return new Date(+m[1], +m[2] - 1, +m[3])
                .toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'});
        }
        const d = new Date(v);
        return isNaN(d) ? String(v) : d.toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta'});
    },
    // Tanggal pinjaman yang paling relevan per status, tanpa kata status
    // (statusnya sudah ditampilkan terpisah, mis. "Lunas · 10 Desember 2026").
    loanDateLabel(l) {
        if (l.status === 'PAID_OFF' && l.paidOffAt) return this.dateId(l.paidOffAt);
        if (l.status === 'CANCELLED' && l.cancelledAt) return this.dateId(l.cancelledAt);
        if ((l.status === 'DISBURSED' || l.status === 'PAID_OFF') && (l.disbursementDate || l.disbursedAt)) {
            return this.dateId(l.disbursementDate || l.disbursedAt);
        }
        if (l.effectiveDate) return this.dateId(l.effectiveDate);
        if (l.updatedAt) return this.dateId(l.updatedAt);
        return '';
    },
    async fetchJson(url) {
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || ('Gagal memuat data dari Kompensa (HTTP ' + res.status + ').'));
            err.apiMessage = data.apiMessage || null;
            err.errorCode = data.errorCode || null;
            err.detail = data.detail || null;
            throw err;
        }
        return data;
    },
    showLoading(el) {
        el.innerHTML =
            '<div class="card p-6" aria-busy="true">' +
                '<div class="flex items-center gap-3 text-sm text-slate-500">' +
                    '<span class="inline-block h-5 w-5 animate-spin rounded-full border-2 border-slate-300 border-t-indigo-600"></span>' +
                    '<span>Memuat data dari Kompensa…</span>' +
                '</div>' +
                '<div class="mt-4 space-y-3">' +
                    '<div class="h-16 animate-pulse rounded-xl bg-slate-100"></div>' +
                    '<div class="h-16 animate-pulse rounded-xl bg-slate-100"></div>' +
                    '<div class="h-16 animate-pulse rounded-xl bg-slate-100"></div>' +
                '</div>' +
            '</div>';
    },
    showError(el, err, retry) {
        // Tampilan pengguna cukup pesan ramah saja. apiMessage/errorCode/detail
        // dari API tetap ada di respons JSON untuk diagnosa, tidak ditampilkan.
        el.innerHTML =
            '<div class="card p-6 text-center">' +
                '<p class="text-sm font-semibold text-rose-600">Maaf, data belum bisa ditampilkan</p>' +
                '<p class="mt-1 text-sm text-slate-600">' + this.esc(err.message) + '</p>' +
                '<button type="button" class="btn-secondary btn-sm mt-4" data-retry>Coba lagi</button>' +
            '</div>';
        const btn = el.querySelector('[data-retry]');
        if (btn && typeof retry === 'function') btn.addEventListener('click', retry);
    },
    showEmpty(el, text) {
        el.innerHTML = '<div class="card p-10 text-center text-sm text-slate-500">' + this.esc(text) + '</div>';
    },
};
</script>
