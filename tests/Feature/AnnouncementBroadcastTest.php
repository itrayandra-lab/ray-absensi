<?php

namespace Tests\Feature;

use App\Events\AnnouncementPublished;
use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AnnouncementBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(): User
    {
        $user = User::create(['name' => 'User', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Permission::findOrCreate('announcements.manage', 'web');
        $user->givePermissionTo(['admin.access', 'announcements.manage']);

        return $user;
    }

    public function test_publishing_broadcasts_the_announcement_to_open_home_pages(): void
    {
        Event::fake([AnnouncementPublished::class]);
        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldReceive('send')->once()->andReturn(1));
        $announcement = Announcement::create(['title' => 'Libur', 'body' => 'Kantor tutup.', 'publish_at' => now(), 'created_by' => $this->user()->id]);

        (new SendAnnouncementPush($announcement->id, $announcement->publish_at->timestamp))
            ->handle(app(PushNotificationService::class));

        Event::assertDispatched(AnnouncementPublished::class, fn ($event) => $event->announcement->is($announcement));
    }

    public function test_broadcast_payload_carries_summary_and_detail_url(): void
    {
        $announcement = Announcement::create([
            'title' => 'Libur', 'body' => 'Kantor tutup.', 'publish_at' => now(),
            'attachment_path' => 'announcements/jadwal.pdf', 'created_by' => $this->user()->id,
        ]);

        $payload = (new AnnouncementPublished($announcement))->broadcastWith();

        $this->assertSame('Libur', $payload['title']);
        $this->assertSame('Kantor tutup.', $payload['excerpt']);
        $this->assertStringEndsWith('/announcements/'.$announcement->id, $payload['url']);
        $this->assertArrayNotHasKey('attachment_url', $payload);
        $this->assertSame('announcement.published', (new AnnouncementPublished($announcement))->broadcastAs());
    }

    public function test_publishing_adds_the_announcement_to_every_users_notifications(): void
    {
        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldReceive('send')->once()->andReturn(1));
        $author = $this->user();
        $other = User::create(['name' => 'Lain', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $announcement = Announcement::create(['title' => 'Libur', 'body' => 'Kantor tutup.', 'publish_at' => now(), 'created_by' => $author->id]);

        (new SendAnnouncementPush($announcement->id, $announcement->publish_at->timestamp))
            ->handle(app(PushNotificationService::class));

        foreach ([$author, $other] as $user) {
            $this->assertSame(1, $user->unreadNotifications()->count());
            $this->assertSame('Pengumuman: Libur', $user->unreadNotifications()->first()->data['title']);
        }
    }

    public function test_home_always_renders_the_live_list_container(): void
    {
        $this->actingAs($this->user())->get(route('home'))
            ->assertOk()
            ->assertSee('id="pengumuman-list"', false);
    }
}
