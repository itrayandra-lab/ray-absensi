<?php

namespace App\Services;

use App\Models\User;
use DevKandil\NotiFire\Contracts\FcmServiceInterface;
use Illuminate\Support\Facades\Log;

/**
 * Kirim notifikasi push ke perangkat user lewat FCM (devkandil/notifire).
 * Token disimpan di kolom users.fcm_token (satu token per user, diperbarui browser saat login/izin diberikan).
 */
class PushNotificationService
{
    public function __construct(private readonly FcmServiceInterface $fcm) {}

    /**
     * Kirim ke semua user, atau hanya user tertentu jika $userIds diisi.
     * Mengembalikan jumlah user yang berhasil dikirimi push.
     */
    public function send(string $title, string $body, string $url, ?array $userIds = null): int
    {
        if (! $this->configured()) {
            Log::warning('Push FCM dilewati: Firebase project/kredensial belum dikonfigurasi (FIREBASE_PROJECT_ID / storage/firebase.json).');

            return 0;
        }

        $tokens = User::query()
            ->when($userIds !== null, fn ($q) => $q->whereIn('id', $userIds))
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token');

        $sent = 0;
        foreach ($tokens as $token) {
            $ok = $this->fcm
                ->withTitle($title)
                ->withBody($body)
                ->withAdditionalData(['url' => $url])
                ->sendNotification($token);
            if ($ok) {
                $sent++;
            }
        }

        return $sent;
    }

    /** Project ID dan file kredensial service account tersedia di config/fcm.php (bawaan paket). */
    private function configured(): bool
    {
        if (empty(config('fcm.project_id'))) {
            return false;
        }
        $path = (string) config('fcm.credentials_path');

        return is_file($path);
    }
}
