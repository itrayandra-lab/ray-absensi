<?php

namespace Tests\Feature;

use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ScheduledAnnouncementTest extends TestCase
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

    public function test_scheduled_announcement_is_hidden_from_home_until_publish_time(): void
    {
        Announcement::create(['title' => 'Belum terbit', 'body' => 'x', 'publish_at' => now()->addDay(), 'created_by' => $this->manager()->id]);
        Announcement::create(['title' => 'Sudah terbit', 'body' => 'y', 'publish_at' => now()->subHour(), 'created_by' => $this->manager()->id]);

        $this->actingAs($this->manager())->get(route('home'))
            ->assertDontSee('Belum terbit')
            ->assertSee('Sudah terbit');
    }

    public function test_push_is_delayed_until_publish_time(): void
    {
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Libur', 'body' => 'Kantor tutup.',
            'publish_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('admin.announcements.index'));

        Queue::assertPushed(SendAnnouncementPush::class, fn ($job) => $job->delay !== null);
        $this->assertTrue(Announcement::firstOrFail()->isScheduled());
    }

    public function test_empty_publish_time_publishes_immediately(): void
    {
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Rapat', 'body' => 'Jam 10.',
        ])->assertRedirect();

        Queue::assertPushed(SendAnnouncementPush::class, fn ($job) => $job->delay === null);
        $this->assertFalse(Announcement::firstOrFail()->isScheduled());
    }

    public function test_expiry_before_publish_time_is_rejected(): void
    {
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Rapat', 'body' => 'Isi.',
            'publish_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'expires_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Announcement::count());
    }
}
