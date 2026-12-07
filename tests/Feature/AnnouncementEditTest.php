<?php

namespace Tests\Feature;

use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AnnouncementEditTest extends TestCase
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

    private function manager(): User
    {
        $user = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Permission::findOrCreate('announcements.manage', 'web');
        $user->givePermissionTo(['admin.access', 'announcements.manage']);

        return $user;
    }

    private function announcement(array $attributes = []): Announcement
    {
        return Announcement::create($attributes + [
            'title' => 'Libur akhir tahun',
            'body' => "Kantor libur 24-26 Desember.\nSilakan atur pekerjaan Anda.",
            'publish_at' => now(),
            'created_by' => $this->manager()->id,
        ]);
    }

    public function test_detail_page_shows_full_title_and_body(): void
    {
        $announcement = $this->announcement();

        $this->actingAs($this->manager())->get(route('admin.announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Libur akhir tahun')
            ->assertSee('Kantor libur 24-26 Desember.', false)
            ->assertSee('Silakan atur pekerjaan Anda.', false);
    }

    public function test_edit_page_is_prefilled(): void
    {
        $announcement = $this->announcement();

        $this->actingAs($this->manager())->get(route('admin.announcements.edit', $announcement))
            ->assertOk()
            ->assertSee('value="Libur akhir tahun"', false)
            ->assertSee('Silakan atur pekerjaan Anda.', false);
    }

    public function test_changing_only_the_title_does_not_schedule_another_push(): void
    {
        Queue::fake();
        $announcement = $this->announcement(['publish_at' => now()->addDay()]);
        SendAnnouncementPush::dispatch($announcement->id, $announcement->publish_at->timestamp)->delay($announcement->publish_at);

        $this->actingAs($this->manager())->put(route('admin.announcements.update', $announcement), [
            'title' => 'Libur akhir tahun (revisi)',
            'body' => $announcement->body,
            'publish_at' => $announcement->publish_at->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('admin.announcements.show', $announcement));

        $this->assertSame('Libur akhir tahun (revisi)', $announcement->fresh()->title);
        Queue::assertPushedTimes(SendAnnouncementPush::class, 1);
    }

    public function test_moving_publish_time_reschedules_push_and_old_job_is_skipped(): void
    {
        Queue::fake();
        $announcement = $this->announcement(['publish_at' => now()->addDay()]);
        $oldTime = $announcement->publish_at->timestamp;
        SendAnnouncementPush::dispatch($announcement->id, $oldTime)->delay($announcement->publish_at);

        $this->actingAs($this->manager())->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'body' => $announcement->body,
            'publish_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        Queue::assertPushedTimes(SendAnnouncementPush::class, 2);

        // Job lama (jadwal lama) dilewati: tidak ada push yang dikirim
        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldNotReceive('send'));
        (new SendAnnouncementPush($announcement->id, $oldTime))->handle(app(PushNotificationService::class));
    }

    public function test_push_is_not_sent_twice_once_marked_as_pushed(): void
    {
        $announcement = $this->announcement(['pushed_at' => now()]);

        $this->mock(PushNotificationService::class, fn ($mock) => $mock->shouldNotReceive('send'));
        (new SendAnnouncementPush($announcement->id, $announcement->publish_at->timestamp))
            ->handle(app(PushNotificationService::class));
    }

    public function test_attachment_can_be_removed(): void
    {
        Storage::fake('public');
        $path = Storage::disk('public')->putFile('announcements', UploadedFile::fake()->create('jadwal.pdf', 50, 'application/pdf'));
        $announcement = $this->announcement(['attachment_path' => $path]);

        $this->actingAs($this->manager())->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'body' => $announcement->body,
            'remove_attachment' => '1',
        ])->assertRedirect();

        $this->assertNull($announcement->fresh()->attachment_path);
        Storage::disk('public')->assertMissing($path);
    }
}
