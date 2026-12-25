<?php

namespace Tests\Feature;

use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AnnouncementCreateTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $user = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Permission::findOrCreate('announcements.manage', 'web');
        $user->givePermissionTo(['admin.access', 'announcements.manage']);

        return $user;
    }

    public function test_list_page_links_to_create_page_instead_of_showing_the_form(): void
    {
        $response = $this->actingAs($this->manager())->get(route('admin.announcements.index'));

        $response->assertOk()
            ->assertSee(route('admin.announcements.create'), false)
            ->assertDontSee('name="title"', false);
    }

    public function test_create_page_has_the_form_with_file_upload(): void
    {
        $this->actingAs($this->manager())->get(route('admin.announcements.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="attachment"', false);
    }

    public function test_announcement_is_saved_with_attachment_on_public_disk(): void
    {
        Storage::fake('public');
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Jadwal libur',
            'body' => 'Kantor tutup Senin.',
            'attachment' => UploadedFile::fake()->create('jadwal.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::firstOrFail();
        $this->assertNotNull($announcement->attachment_path);
        Storage::disk('public')->assertExists($announcement->attachment_path);
        Queue::assertPushed(SendAnnouncementPush::class);
    }

    public function test_announcement_without_attachment_is_still_saved(): void
    {
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Rapat', 'body' => 'Rapat bulanan jam 10.',
        ])->assertRedirect();

        $this->assertNull(Announcement::firstOrFail()->attachment_path);
    }

    public function test_attachment_must_be_pdf_or_image(): void
    {
        Queue::fake();

        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Rapat', 'body' => 'Isi.',
            'attachment' => UploadedFile::fake()->create('data.exe', 10),
        ])->assertSessionHasErrors('attachment');

        $this->assertSame(0, Announcement::count());
    }

    public function test_create_form_is_redisplayed_with_old_input_after_validation_error(): void
    {
        // expires_at sebelum publish_at -> redirect back withInput(). Form harus tampil lagi
        // dengan nilai lama, bukan error "htmlspecialchars(): array given" dari time-input.
        $this->actingAs($this->manager())->post(route('admin.announcements.store'), [
            'title' => 'Rapat',
            'body' => 'Isi.',
            'publish_at' => '2026-12-25T08:30',
            'expires_at' => '2026-12-24T09:15',
        ])->assertSessionHasErrors('expires_at');

        $this->get(route('admin.announcements.create'))
            ->assertOk()
            ->assertSee('2026-12-25', false)
            ->assertSee('08:30', false)
            ->assertSee('2026-12-24', false)
            ->assertSee('09:15', false);
    }
}
