import './bootstrap';
import './push';
import './live-announcements';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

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
