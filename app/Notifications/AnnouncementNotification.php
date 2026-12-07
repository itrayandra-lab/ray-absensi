<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Pengumuman yang baru terbit masuk ke daftar notifikasi (ikon lonceng) setiap karyawan. */
class AnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Announcement $announcement)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'key' => 'announcement-'.$this->announcement->id,
            'title' => 'Pengumuman: '.Str::limit($this->announcement->title, 80),
            'body' => Str::limit($this->announcement->body, 140),
            'url' => route('home').'#pengumuman',
        ];
    }
}
