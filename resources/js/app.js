import './bootstrap';
import './push';
import './live-announcements';
// Urutan wajib (sesuai halaman resmi): jquery-global memasang window.jQuery, BARU clockpicker dievaluasi.
import $ from './jquery-global';
import '../vendor/clockpicker/jquery-clockpicker.js';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// ClockPicker dari zip resmi (weareoutman.github.io/clockpicker), file lokal di resources/vendor/clockpicker — tanpa CDN.
// Penjaga anti-ganda memakai WeakSet, BUKAN atribut data-clockpicker: plugin memeriksa $(el).data('clockpicker')
// dan mengira elemen sudah terinisialisasi bila atribut itu ada, sehingga clockpicker tidak pernah dipasang.
const inited = new WeakSet();
// Popup jam selebar ~290px: bila input dekat tepi kanan layar, popup dibuka ke kiri (align right)
// supaya tidak menabar keluar layar. Capture phase: jalan sebelum handler focus milik plugin.
document.addEventListener('focusin', (e) => {
    const el = e.target.closest?.('.time-picker');
    const picker = el ? $(el).data('clockpicker') : null;
    if (picker) {
        picker.options.align = el.getBoundingClientRect().left + 300 > window.innerWidth ? 'right' : 'left';
    }
}, true);
const initTimePickers = () => document.querySelectorAll('.time-picker').forEach((el) => {
    if (inited.has(el)) return;
    inited.add(el);
    $(el).clockpicker({
        placement: 'bottom',
        align: 'left',
        donetext: 'Selesai',
        autoclose: true,
        twelvehour: false, // 24 jam, dial 0-23 seperti contoh resmi
    });
    el.addEventListener('change', () => el.dispatchEvent(new Event('input', { bubbles: true })));
    // Ketikan manual dibatasi format JJ:MM: hanya digit, jam maks 23, menit maks 59 (mis. "21212" -> "21:21").
    el.addEventListener('input', () => {
        let d = el.value.replace(/\D/g, '').slice(0, 4);
        if (d.length > 0 && +d[0] > 2) d = '2' + d.slice(1);
        if (d.length > 1) { const max = d[0] === '2' ? 3 : 9; if (+d[1] > max) d = d[0] + max + d.slice(2); }
        if (d.length > 2 && +d[2] > 5) d = d.slice(0, 2) + '5' + d.slice(3);
        const v = d.length > 2 ? d.slice(0, 2) + ':' + d.slice(2) : d;
        if (v !== el.value) { el.value = v; el.setSelectionRange(v.length, v.length); }
    });
});
// Jaring pengaman sinkronisasi datetime-input: saat form disubmit, nilai hidden input
// selalu ditulis ulang dari tanggal + jam yang terlihat, apa pun state Alpine-nya
// (mis. jam dipilih lewat dial ClockPicker yang hanya memicu event change).
document.addEventListener('submit', (e) => {
    e.target.querySelectorAll('.time-picker').forEach((tp) => {
        const wrap = tp.closest('[x-data]');
        const hidden = wrap?.querySelector('input[type="hidden"][name]');
        const date = wrap?.querySelector('input[type="date"]');
        if (hidden && date) {
            hidden.value = date.value ? `${date.value}T${tp.value || '00:00'}` : '';
        }
    });
}, true);
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', initTimePickers) : initTimePickers();
new MutationObserver(initTimePickers).observe(document.documentElement, { childList: true, subtree: true });

// Pesan validasi bawaan browser (HTML5) dalam bahasa Indonesia, apa pun bahasa Chrome pengguna.
const pesanValidasi = (el) => {
    const v = el.validity;
    if (v.valueMissing) return el.type === 'checkbox' ? 'Centang kolom ini untuk melanjutkan.' : el.tagName === 'SELECT' ? 'Pilih salah satu opsi.' : 'Kolom ini wajib diisi.';
    if (v.typeMismatch) return el.type === 'email' ? 'Format email tidak sesuai.' : 'Format data tidak sesuai.';
    if (v.tooShort) return `Minimal ${el.minLength} karakter.`;
    if (v.tooLong) return `Maksimal ${el.maxLength} karakter.`;
    if (v.rangeUnderflow) return `Nilai minimal ${el.min}.`;
    if (v.rangeOverflow) return `Nilai maksimal ${el.max}.`;
    if (v.patternMismatch) return 'Format data tidak sesuai.';
    return '';
};
document.addEventListener('invalid', (e) => e.target.setCustomValidity(pesanValidasi(e.target)), true);
document.addEventListener('input', (e) => e.target.setCustomValidity?.(''), true);

// Tabel admin: label tiap sel diambil dari header kolomnya, dipakai sebagai judul di tampilan kartu (HP).
document.querySelectorAll('table.table-modern').forEach((table) => {
    const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((tr) => {
        [...tr.children].forEach((td, i) => {
            if (td.tagName === 'TD' && !td.hasAttribute('colspan')) td.dataset.label = heads[i] ?? '';
        });
    });
});

// Modal konfirmasi bersama: menggantikan confirm() dan alert() bawaan browser.
// Mengembalikan Promise<boolean>. hideCancel = true dipakai untuk pemberitahuan (satu tombol).
window.humoraConfirm = ({ title = 'Konfirmasi', message = '', confirmText = 'Ya', tone = 'primary', hideCancel = false } = {}) =>
    new Promise((resolve) => {
        const dlg = document.getElementById('confirm-dialog');
        const ok = dlg.querySelector('[data-confirm-ok]');
        const cancel = dlg.querySelector('[data-confirm-cancel]');
        dlg.querySelector('[data-confirm-title]').textContent = title;
        dlg.querySelector('[data-confirm-message]').textContent = message;
        ok.textContent = confirmText;
        ok.className = tone === 'danger' ? 'btn-danger' : 'btn-primary';
        cancel.style.display = hideCancel ? 'none' : '';

        const finish = (value) => { dlg.close(); resolve(value); };
        ok.onclick = () => finish(true);
        cancel.onclick = () => finish(false);
        dlg.oncancel = (e) => { e.preventDefault(); finish(false); }; // tombol Esc
        dlg.showModal();
        ok.focus();
    });

// Form atau tombol dengan data-confirm: minta konfirmasi lewat modal sebelum dikirim.
// Atribut: data-confirm (pesan), data-confirm-title, data-confirm-text, data-confirm-tone="danger".
// Tombol (submitter) boleh punya atribut sendiri; jika tidak, dipakai atribut form.
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (form.dataset.confirmed) { delete form.dataset.confirmed; return; }

    const src = e.submitter?.dataset.confirm ? e.submitter.dataset : form.dataset;
    if (!src.confirm) return;
    e.preventDefault();

    const ok = await window.humoraConfirm({
        title: src.confirmTitle || 'Konfirmasi',
        message: src.confirm,
        confirmText: src.confirmText || 'Ya',
        tone: src.confirmTone === 'danger' ? 'danger' : 'primary',
    });
    if (!ok) return;

    form.dataset.confirmed = '1';
    e.submitter ? form.requestSubmit(e.submitter) : form.requestSubmit();
});
