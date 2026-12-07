<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\MissingPunchNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Pengumuman di Home dan ikon bel notifikasi di pojok kanan atas. */
class AnnouncementAndBellTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** User biasa. Role `employee` tidak membawa permission apa pun. */
    private function user(): User
    {
        return User::create(['name' => 'Budi', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
    }

    /** Admin dengan permission yang diberikan secara eksplisit. */
    private function admin(array $permissions): User
    {
        $user = $this->user();
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_home_shows_active_announcement_and_hides_expired(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        Announcement::create(['title' => 'Libur akhir tahun', 'body' => 'Kantor tutup 31 Des.', 'expires_at' => '2026-12-31 23:59:00']);
        Announcement::create(['title' => 'Pengumuman lama', 'body' => 'Sudah lewat.', 'expires_at' => '2026-11-01 00:00:00']);

        $this->actingAs($this->user())->get(route('home'))
            ->assertOk()
            ->assertSee('Libur akhir tahun')
            ->assertSee('Kantor tutup 31 Des.')
            ->assertDontSee('Pengumuman lama');
    }

    public function test_user_without_permission_cannot_manage_announcements(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get(route('admin.announcements.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.announcements.store'), ['title' => 'X', 'body' => 'Y']);

        $this->assertSame(0, Announcement::count());
    }

    public function test_admin_publishes_announcement_with_optional_expiry(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        $admin = $this->admin(['announcements.manage']);

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Jadwal cut-off', 'body' => 'Cut-off tanggal 25.', 'expires_at' => '2026-12-26T00:00',
        ])->assertSessionHasNoErrors();

        $announcement = Announcement::first();
        $this->assertSame($admin->id, $announcement->created_by);
        $this->assertSame('2026-12-26', $announcement->expires_at->toDateString());

        // Tanggal berakhir yang sudah lewat ditolak
        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Salah', 'body' => 'Tanggal lampau', 'expires_at' => '2026-11-01T00:00',
        ])->assertSessionHasErrors('expires_at');
    }

    public function test_bell_shows_unread_notifications_in_header(): void
    {
        $user = $this->user();
        $user->notify(new MissingPunchNotification('k1', Carbon::parse('2026-12-03'), ['pulang']));

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('Absen 03 Des belum lengkap');
    }

    public function test_bell_without_notifications_shows_empty_state(): void
    {
        $this->actingAs($this->user())->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi.');
    }
}
