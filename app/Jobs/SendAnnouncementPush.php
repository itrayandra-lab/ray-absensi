<?php

namespace App\Jobs;

use App\Events\AnnouncementPublished;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use App\Services\PushNotificationService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Kirim notifikasi push untuk pengumuman saat waktu terbitnya tiba. Dijalankan lewat antrean. */
class SendAnnouncementPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /** $publishAt: waktu terbit (timestamp) saat job ini dijadwalkan. Jika jadwal sudah diubah, job ini dilewati. */
    public function __construct(public int $announcementId, public ?int $publishAt = null)
    {
    }

    public function handle(PushNotificationService $push): void
    {
        $announcement = Announcement::find($this->announcementId);
        if (! $announcement || $announcement->pushed_at !== null) {
            return;
        }
        if ($this->publishAt !== null && $announcement->publish_at?->timestamp !== $this->publishAt) {
            return;
        }

        // Home yang sedang terbuka langsung diperbarui; gagal broadcast tidak boleh menghalangi push
        try {
            event(new AnnouncementPublished($announcement));
        } catch (\Throwable $e) {
            report($e);
        }

        // Masuk ke daftar notifikasi (lonceng) semua pengguna, lalu dikirim sebagai push
        Notification::send(
            User::query()->get(),
            new AnnouncementNotification($announcement),
        );

        $push->send(
            'Pengumuman: '.Str::limit($announcement->title, 80),
            Str::limit($announcement->body, 140),
            route('home').'#pengumuman',
        );

        $announcement->forceFill(['pushed_at' => now()])->save();
    }
}
