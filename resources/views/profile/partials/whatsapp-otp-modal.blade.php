{{-- Popup verifikasi nomor WhatsApp (OTP 4 angka, sebulan sekali, tanggal acak per pengguna) --}}
@php
    $otpService = app(\App\Services\WhatsappOtpService::class);
    // Di environment local, penundaan "Nanti saja" diabaikan supaya popup bisa muncul lagi kapan saja (untuk pengujian).
    // Di production, setelah ditutup popup baru muncul lagi besok.
    $waOtpSnoozed = config('app.env') !== 'local' && session('wa-otp-dismissed') === now()->toDateString();
    $otpDue = $employee && $otpService->isDue($user) && ! $waOtpSnoozed;
    // OTP yang sudah terkirim sebelum halaman ter-refresh: langsung buka di langkah input OTP.
    $waOtpPending = $otpDue ? $otpService->pendingOtp($user) : null;
@endphp

@if ($otpDue)
    <div x-data="{
            open: true,
            step: '{{ $waOtpPending ? "otp" : "info" }}',
            phone: '{{ $waOtpPending['phone'] ?? $employee->phone ?? '' }}',
            editingPhone: false,
            code: '',
            error: '',
            message: '',
            loading: false,
            remaining: {{ (int) ($waOtpPending['remaining_seconds'] ?? 0) }},
            timer: null,
            csrf: document.querySelector('meta[name=csrf-token]')?.content ?? '',
            init() { if (this.step === 'otp' && this.remaining > 0) this.startCountdown(this.remaining); },
            formatRemaining() {
                const m = Math.floor(this.remaining / 60);
                const s = this.remaining % 60;
                return m + ':' + String(s).padStart(2, '0');
            },
            startCountdown(seconds) {
                this.remaining = Math.max(0, parseInt(seconds || 0, 10));
                if (this.timer) clearInterval(this.timer);
                if (this.remaining <= 0) return;
                this.timer = setInterval(() => {
                    if (this.remaining > 0) { this.remaining--; }
                    if (this.remaining <= 0) { clearInterval(this.timer); this.timer = null; }
                }, 1000);
            },
            stopCountdown() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
            async post(url, payload) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw data;
                return data;
            },
            async sendOtp() {
                this.loading = true; this.error = '';
                try {
                    const data = await this.post('{{ route('whatsapp-otp.send') }}', { phone: this.editingPhone ? this.phone : null });
                    this.phone = data.phone; this.step = 'otp';
                    this.message = data.message;
                    this.startCountdown(data.expires_in ?? 300);
                } catch (e) {
                    this.error = e.errors?.phone?.[0] ?? e.message ?? 'OTP gagal dikirim. Coba lagi.';
                    // OTP sebelumnya masih tertunda (mis. setelah refresh): langsung ke langkah input OTP.
                    if ((e.errors?.phone?.[0] ?? '').includes('baru saja dikirim')) { this.step = 'otp'; this.error = ''; this.message = 'Kode sebelumnya masih berlaku. Silakan masukkan kodenya.'; if (this.remaining <= 0) this.startCountdown(300); }
                }
                this.loading = false;
            },
            async verifyOtp() {
                this.loading = true; this.error = '';
                try {
                    const data = await this.post('{{ route('whatsapp-otp.verify') }}', { code: this.code });
                    this.phone = data.phone; this.step = 'done';
                    this.stopCountdown();
                } catch (e) { this.error = e.errors?.code?.[0] ?? e.message ?? 'Kode OTP salah. Coba lagi.'; }
                this.loading = false;
            },
            async dismiss() {
                this.open = false;
                this.stopCountdown();
                try { await this.post('{{ route('whatsapp-otp.dismiss') }}', {}); } catch (e) { /* tetap refresh agar popup tertutup */ }
                window.location.reload();
            },
         }"
        @keydown.escape.window="if (step !== 'done') dismiss()"
        class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="wa-otp-title">
        <div class="absolute inset-0 bg-slate-900/60" @click="if (step !== 'done') dismiss()"></div>

        <div class="relative w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl" x-show="open" x-cloak x-transition>
            {{-- Langkah 1: info nomor tujuan --}}
            <div x-show="step === 'info'">
                <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm3.75 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm3.75 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM21 12c0 4.556-4.03 8.25-9 8.25a9.76 9.76 0 01-2.555-.337L4.5 21.75l1.612-4.586A8.25 8.25 0 013 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                </div>
                <h2 id="wa-otp-title" class="text-center text-lg font-bold text-slate-900">Pastikan Nomor WhatsApp Anda Aktif</h2>
                <p class="mt-2 text-center text-sm text-slate-600">
                    Sekali sebulan kami meminta Anda memastikan nomor WhatsApp masih aktif, agar info penting (absensi, izin, dan pengumuman) selalu sampai ke Anda.
                </p>
                <p class="mt-3 text-center text-sm text-slate-600">Kode OTP akan dikirim ke nomor:</p>
                <p class="mt-1 text-center font-mono text-xl font-bold tracking-wide text-slate-900" x-text="phone || '-'"></p>

                <div x-show="editingPhone" x-cloak class="mt-3">
                    <label class="label" for="wa-otp-phone">Nomor WhatsApp baru</label>
                    <input id="wa-otp-phone" type="tel" inputmode="numeric" x-model="phone" @input="phone = phone.replace(/\D/g, '')" maxlength="16" placeholder="08xxxxxxxxxx" class="input text-center font-mono" autocomplete="tel">
                </div>

                <p x-show="error" x-cloak class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-center text-sm text-rose-700" x-text="error"></p>

                <div class="mt-5 space-y-2">
                    <button type="button" class="btn-primary w-full" :disabled="loading" @click="sendOtp()">
                        <span x-show="!loading">Kirim OTP ke WhatsApp</span><span x-show="loading" x-cloak>Mengirim…</span>
                    </button>
                    <button type="button" class="btn-secondary w-full" @click="editingPhone = !editingPhone" x-text="editingPhone ? 'Pakai nomor tersimpan' : 'Ganti nomor'"></button>
                    <button type="button" class="w-full py-1 text-sm text-slate-500 hover:text-slate-700" @click="dismiss()">Nanti saja (ingatkan besok)</button>
                </div>
            </div>

            {{-- Langkah 2: input OTP --}}
            <div x-show="step === 'otp'" x-cloak>
                <h2 class="text-center text-lg font-bold text-slate-900">Masukkan Kode OTP</h2>
                <p class="mt-2 text-center text-sm text-slate-600">Kami sudah mengirim 4 angka kode ke WhatsApp <span class="font-mono font-semibold text-slate-800" x-text="phone"></span>.</p>

                <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="4" x-model="code"
                    @input="code = code.replace(/\D/g, '')"
                    @keydown.enter="verifyOtp()"
                    class="input mt-4 text-center font-mono text-3xl font-bold tracking-[0.5em]" placeholder="••••" aria-label="Kode OTP 4 angka">

                <p x-show="error" x-cloak class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-center text-sm text-rose-700" x-text="error"></p>
                <p x-show="message && !error" x-cloak class="mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-center text-sm text-emerald-700" x-text="message"></p>

                <div class="mt-5 space-y-2">
                    <button type="button" class="btn-primary w-full" :disabled="loading || code.length !== 4 || remaining <= 0" @click="verifyOtp()">
                        <span x-show="!loading">Verifikasi OTP</span><span x-show="loading" x-cloak>Memeriksa…</span>
                    </button>
                    <div class="flex items-center justify-between text-sm">
                        <button type="button" class="link" @click="step = 'info'; editingPhone = true">Ganti nomor</button>
                        <button type="button" class="link" :disabled="loading" @click="sendOtp()">Kirim ulang OTP</button>
                    </div>
                    <p class="pt-1 text-center text-sm" :class="remaining > 0 ? 'text-slate-500' : 'text-rose-600'">
                        <template x-if="remaining > 0">
                            <span>Kode kedaluwarsa dalam <span class="font-mono font-semibold" x-text="formatRemaining()"></span></span>
                        </template>
                        <template x-if="remaining <= 0">
                            <span>Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.</span>
                        </template>
                    </p>
                </div>
            </div>

            {{-- Langkah 3: berhasil --}}
            <div x-show="step === 'done'" x-cloak class="text-center">
                <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-emerald-600">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <h2 class="text-lg font-bold text-slate-900">Nomor WhatsApp Terverifikasi</h2>
                <p class="mt-2 text-sm text-slate-600">Nomor <span class="font-mono font-semibold text-slate-800" x-text="phone"></span> sekarang menjadi nomor WhatsApp yang tersimpan untuk Anda. Terima kasih!</p>
                <button type="button" class="btn-primary mt-5 w-full" @click="window.location.reload()">Selesai</button>
            </div>
        </div>
    </div>
@endif
