<?php

namespace App\Services;

use App\Models\User;
use App\Models\WhatsappVerification;
use App\Notifications\WhatsappNumberVerifiedNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * OTP WhatsApp 4 angka untuk memastikan nomor karyawan aktif, sebulan sekali.
 *
 * Jadwal per pengguna acak: tanggal jatuh tempo bulan ini diturunkan deterministik
 * dari crc32(user_id + tahun-bulan) sehingga berbeda-beda antar pengguna dan bulan.
 * Popup muncul mulai tanggal itu sampai verifikasi dilakukan (bisa ditunda sehari).
 */
class WhatsappOtpService
{
    private const OTP_TTL_MINUTES = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly WahaClient $waha) {}

    /** Tanggal (1–28) verifikasi bulan ini untuk pengguna tertentu. */
    public static function dueDayFor(int $userId, CarbonInterface $date): int
    {
        return 1 + ((int) sprintf('%u', crc32($userId.'-'.$date->format('Y-m'))) % 28);
    }

    /** Orang yang boleh memverifikasi nomor adalah karyawan (nomornya nomor karyawan). */
    public function isDue(User $user, ?CarbonInterface $now = null): bool
    {
        if (! $user->employee) {
            return false;
        }

        $now ??= Carbon::now();
        // Munculkan hanya siang ke atas (>= 12:00), jangan pagi. Di local bebas untuk pengujian.
        if (config('app.env') !== 'local' && $now->hour < 12) {
            return false;
        }

        $dueDate = $now->copy()->startOfMonth()->day(self::dueDayFor($user->id, $now));
        if ($now->lessThan($dueDate)) {
            return false;
        }

        $last = WhatsappVerification::where('user_id', $user->id)->latest('verified_at')->first()?->verified_at;

        return ! $last || $last->lessThan($dueDate);
    }

    /** Normalisasi nomor Indonesia ke digit internasional (62…) atau null bila tidak valid. */
    public static function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^62\d{9,13}$/', $digits) ? $digits : null;
    }

    /** Digit internasional (62…) ke format lokal tersimpan (0…). */
    public static function toLocalPhone(string $international): string
    {
        return str_starts_with($international, '62') ? '0'.substr($international, 2) : $international;
    }

    /**
     * Kirim OTP ke nomor (bawaan: nomor karyawan; boleh diganti pengguna).
     *
     * @return array{phone: string} nomor lokal tujuan pengiriman
     *
     * @throws ValidationException nomor invalid / masih cooldown
     * @throws WahaApiException    pengiriman gagal
     */
    public function sendOtp(User $user, ?string $phoneInput = null): array
    {
        $employee = $user->employee
            ?? throw ValidationException::withMessages(['phone' => 'Akun Anda belum terhubung ke data karyawan.']);

        $international = self::normalizePhone($phoneInput ?: (string) $employee->phone);
        if (! $international) {
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp belum valid. Periksa kembali nomornya (awali dengan 08… atau 62…).']);
        }

        $key = $this->cacheKey($user);
        $existing = Cache::get($key);
        if (is_array($existing) && isset($existing['sent_at']) && now()->diffInSeconds($existing['sent_at']) < self::RESEND_COOLDOWN_SECONDS) {
            throw ValidationException::withMessages(['phone' => 'OTP baru saja dikirim. Tunggu sebentar sebelum meminta kirim ulang.']);
        }

        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        try {
            $this->waha->sendText($international, $this->message($user, $code));
        } catch (WahaApiException $e) {
            Cache::forget($key);

            throw $e;
        }

        Cache::put($key, [
            'hash' => hash('sha256', $code),
            'phone' => $international,
            'attempts' => 0,
            'sent_at' => now()->toDateTimeString(),
        ], now()->addMinutes(self::OTP_TTL_MINUTES));

        return ['phone' => self::toLocalPhone($international), 'expires_in' => self::OTP_TTL_MINUTES * 60];
    }

    /**
     * Periksa OTP, lalu simpan nomor terverifikasi menggantikan nomor karyawan
     * dan beri notifikasi database ke HR & super_admin.
     *
     * @return array{phone: string} nomor lokal yang tersimpan
     *
     * @throws ValidationException OTP kedaluwarsa / salah / terlalu banyak percobaan
     */
    public function verifyOtp(User $user, string $code): array
    {
        $employee = $user->employee
            ?? throw ValidationException::withMessages(['code' => 'Akun Anda belum terhubung ke data karyawan.']);

        $key = $this->cacheKey($user);
        $pending = Cache::get($key);
        if (! is_array($pending) || empty($pending['hash'])) {
            throw ValidationException::withMessages(['code' => 'Kode OTP sudah kedaluwarsa atau belum diminta. Kirim ulang OTP.']);
        }

        if (! hash_equals($pending['hash'], hash('sha256', $code))) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($key);

                throw ValidationException::withMessages(['code' => 'OTP salah terlalu banyak kali. Kirim ulang OTP.']);
            }
            Cache::put($key, $pending, now()->addMinutes(self::OTP_TTL_MINUTES));

            throw ValidationException::withMessages(['code' => 'Kode OTP salah. Periksa kembali 4 angka yang Anda terima.']);
        }

        Cache::forget($key);

        $localPhone = self::toLocalPhone($pending['phone']);
        $oldPhone = $employee->phone ? self::toLocalPhone(self::normalizePhone((string) $employee->phone) ?? (string) $employee->phone) : null;

        $employee->update(['phone' => $localPhone]);
        WhatsappVerification::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'phone' => $localPhone,
            'verified_at' => now(),
        ]);

        // Notifikasi ke HR & super_admin hanya bila nomor benar-benar diganti.
        $changed = $oldPhone && $oldPhone !== $localPhone;
        if ($changed) {
            $recipients = User::whereHas('roles', fn ($r) => $r->whereIn('name', [User::ROLE_HR, User::ROLE_SUPER_ADMIN]))
                ->where('id', '!=', $user->id)
                ->get();
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new WhatsappNumberVerifiedNotification(
                    $employee->name,
                    $employee->employee_code,
                    $employee->id,
                    $localPhone,
                    $oldPhone,
                ));
            }
        }

        return ['phone' => $localPhone];
    }

    /**
     * OTP yang masih tertunda untuk pengguna (mis. setelah halaman ter-refresh
     * di tengah proses), agar popup bisa langsung dibuka di langkah input OTP.
     *
     * @return array{phone: string, remaining_seconds: int}|null nomor lokal tujuan OTP dan sisa waktunya
     */
    public function pendingOtp(User $user): ?array
    {
        $pending = Cache::get($this->cacheKey($user));
        if (! is_array($pending) || empty($pending['phone'])) {
            return null;
        }

        $elapsed = isset($pending['sent_at']) ? max(0, now()->timestamp - Carbon::parse($pending['sent_at'])->timestamp) : 0;

        return [
            'phone' => self::toLocalPhone($pending['phone']),
            'remaining_seconds' => max(0, self::OTP_TTL_MINUTES * 60 - $elapsed),
        ];
    }

    private function cacheKey(User $user): string
    {
        return 'wa-otp:'.$user->id;
    }

    private function message(User $user, string $code): string
    {
        return "Halo {$user->name},\n\n"
            ."Kode verifikasi (OTP) nomor WhatsApp Anda untuk aplikasi Humora:\n\n"
            ."*{$code}*\n\n"
            .'Berlaku 5 menit. Abaikan pesan ini jika Anda tidak merasa memintanya.';
    }
}
