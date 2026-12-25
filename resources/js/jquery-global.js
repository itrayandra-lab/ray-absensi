import $ from 'jquery';

// Dipasang ke window PALING PERTAMA (di-import sebelum clockpicker di app.js).
// ClockPicker membaca window.jQuery saat file-nya dievaluasi, jadi urutan ini wajib.
window.jQuery = $;
window.$ = $;

export default $;
