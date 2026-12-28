<?php

namespace Tests\Feature;

use App\Jobs\SendAnnouncementPush;
use App\Models\User;
use App\Services\PushNotificationService;
use DevKandil\NotiFire\Contracts\FcmServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $permissions = []): User
    {
        $user = User::create(['name' => 'User', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_device_token_is_stored_on_the_user(): void
    {
        $user = $this->user();

        $this->actingAs($user)->postJson(route('push-tokens.store'), ['fcm_token' => 'abc'])->assertOk();
        $this->actingAs($user)->postJson(route('push-tokens.store'), ['fcm_token' => 'abc'])->assertOk();

        $this->assertSame('abc', $user->fresh()->fcm_token);
        $this->assertSame('abc', $user->fresh()->getFcmToken());
    }

    public function test_guest_cannot_register_a_token(): void
    {
        $this->postJson(route('push-tokens.store'), ['fcm_token' => 'abc'])->assertUnauthorized();
        $this->assertSame(0, User::whereNotNull('fcm_token')->count());
    }

    public function test_publishing_an_announcement_queues_a_push(): void
    {
        Queue::fake();
        $admin = $this->user(['announcements.manage']);

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Libur nasional', 'body' => 'Kantor libur Senin.',
        ])->assertRedirect();

        Queue::assertPushed(SendAnnouncementPush::class);
    }

    public function test_service_sends_nothing_when_firebase_not_configured(): void
    {
        config(['fcm.project_id' => null]);
        $user = $this->user();
        $user->updateFcmToken('token-a');

        $this->mock(FcmServiceInterface::class, fn ($mock) => $mock->shouldNotReceive('sendNotification'));

        $this->assertSame(0, app(PushNotificationService::class)->send('Judul', 'Isi', 'https://example.test/'));
    }

    public function test_service_sends_to_every_registered_device(): void
    {
        $credentials = tempnam(sys_get_temp_dir(), 'fcm');
        config(['fcm.project_id' => 'humora-notification', 'fcm.credentials_path' => $credentials]);

        $a = $this->user();
        $a->updateFcmToken('token-a');
        $b = $this->user();
        $b->updateFcmToken('token-b');
        $this->user(); // tanpa token: dilewati

        $this->mock(FcmServiceInterface::class, function ($mock) {
            $mock->shouldReceive('withTitle')->andReturnSelf();
            $mock->shouldReceive('withBody')->andReturnSelf();
            $mock->shouldReceive('withAdditionalData')->andReturnSelf();
            $mock->shouldReceive('sendNotification')->times(2)->andReturn(true);
        });

        $sent = app(PushNotificationService::class)->send('Judul', 'Isi', 'https://example.test/');

        $this->assertSame(2, $sent);
        @unlink($credentials);
    }
}
