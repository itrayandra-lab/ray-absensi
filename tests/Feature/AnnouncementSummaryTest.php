<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Home hanya menampilkan ringkasan pengumuman. Isi lengkap ada di halaman detail. */
class AnnouncementSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
    }

    public function test_home_shows_excerpt_and_link_to_detail(): void
    {
        $long = str_repeat('Isi panjang pengumuman. ', 20).'AKHIR_ISI';
        $announcement = Announcement::create(['title' => 'Libur akhir tahun', 'body' => $long, 'publish_at' => now()->subHour()]);

        $this->actingAs($this->user())->get(route('home'))
            ->assertOk()
            ->assertSee('Libur akhir tahun')
            ->assertSee(route('pengumuman.show', $announcement), false)
            ->assertDontSee('AKHIR_ISI');
    }

    public function test_detail_shows_full_body_for_active_announcement(): void
    {
        $announcement = Announcement::create(['title' => 'Libur akhir tahun', 'body' => 'Isi lengkap AKHIR_ISI', 'publish_at' => now()->subHour()]);

        $this->actingAs($this->user())->get(route('pengumuman.show', $announcement))
            ->assertOk()
            ->assertSee('Isi lengkap AKHIR_ISI');
    }

    public function test_expired_announcement_detail_is_not_found(): void
    {
        $announcement = Announcement::create(['title' => 'Lama', 'body' => 'Sudah lewat', 'publish_at' => now()->subDays(3), 'expires_at' => now()->subDay()]);

        $this->actingAs($this->user())->get(route('pengumuman.show', $announcement))->assertNotFound();
    }
}
