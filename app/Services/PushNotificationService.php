<?php

namespace App\Services;

use App\Models\PushToken;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;

/** Kirim notifikasi push ke semua perangkat yang terdaftar lewat FCM. */
class PushNotificationService
{
    public function __construct(private readonly Messaging $messaging)
    {
    }

    /**
     * Kirim ke semua perangkat, atau hanya ke user tertentu jika $userIds diisi.
     * Mengembalikan jumlah perangkat yang berhasil dikirimi. Token yang sudah tidak valid dihapus.
     */
    public function send(string $title, string $body, string $url, ?array $userIds = null): int
    {
        $message = CloudMessage::fromArray([
            'notification' => ['title' => $title, 'body' => $body],
            'data' => ['url' => $url],
            'webpush' => ['fcm_options' => ['link' => $url]],
        ]);

        $sent = 0;
        // FCM menerima maksimal 500 token per pengiriman
        $query = PushToken::query()->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds));
        foreach (array_chunk($query->pluck('token')->all(), 500) as $tokens) {
            $report = $this->messaging->sendMulticast($message, $tokens);
            $sent += $report->successes()->count();
            PushToken::whereIn('token', $report->invalidTokens())->delete();
        }

        return $sent;
    }
}
