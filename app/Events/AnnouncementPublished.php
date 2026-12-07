<?php

namespace App\Events;

use App\Models\Announcement;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Pengumuman terbit: dikirim ke semua browser yang sedang membuka Home, tanpa perlu reload. */
class AnnouncementPublished implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public Announcement $announcement)
    {
    }

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return [new Channel('announcements')];
    }

    public function broadcastAs(): string
    {
        return 'announcement.published';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'body' => $this->announcement->body,
            'published_at' => $this->announcement->publish_at?->translatedFormat('d M Y'),
            'attachment_url' => $this->announcement->attachment_path
                ? asset('storage/'.$this->announcement->attachment_path)
                : null,
        ];
    }
}
