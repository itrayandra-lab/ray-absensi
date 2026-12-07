{{-- Modal konfirmasi bersama. Dibuka lewat window.humoraConfirm() di resources/js/app.js,
     atau otomatis untuk form/tombol yang punya atribut data-confirm. --}}
<dialog id="confirm-dialog" class="w-full max-w-sm rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/40" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <div class="space-y-3 p-6">
        <h3 id="confirm-title" data-confirm-title class="text-base font-semibold text-slate-900">Konfirmasi</h3>
        <p id="confirm-message" data-confirm-message class="text-sm leading-relaxed text-slate-600"></p>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-confirm-cancel class="btn-secondary">Batal</button>
            <button type="button" data-confirm-ok class="btn-primary">Ya</button>
        </div>
    </div>
</dialog>
