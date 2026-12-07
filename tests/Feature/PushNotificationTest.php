<?php

namespace Tests\Feature;

use App\Jobs\SendAnnouncementPush;
use App\Models\PushToken;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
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

    public function test_device_token_is_stored_once_for_the_logged_in_user(): void
    {
        $user = $this->user();

        $this->actingAs($user)->postJson(route('push-tokens.store'), ['token' => 'abc'])->assertOk();
        $this->actingAs($user)->postJson(route('push-tokens.store'), ['token' => 'abc'])->assertOk();

        $this->assertSame(1, PushToken::count());
        $this->assertSame($user->id, PushToken::first()->user_id);
    }

    public function test_guest_cannot_register_a_token(): void
    {
        $this->postJson(route('push-tokens.store'), ['token' => 'abc'])->assertUnauthorized();
        $this->assertSame(0, PushToken::count());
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

    public function test_service_sends_to_every_registered_device(): void
    {
        $user = $this->user();
        PushToken::create(['user_id' => $user->id, 'token' => 'token-a']);
        PushToken::create(['user_id' => $user->id, 'token' => 'token-b']);

        $report = MulticastSendReport::withItems([
            SendReport::success(MessageTarget::with(MessageTarget::TOKEN, 'token-a'), []),
            SendReport::success(MessageTarget::with(MessageTarget::TOKEN, 'token-b'), []),
        ]);
        $this->mock(Messaging::class, function ($mock) use ($report) {
            $mock->shouldReceive('sendMulticast')->once()->andReturn($report);
        });

        $sent = app(PushNotificationService::class)->send('Judul', 'Isi', 'https://example.test/');

        $this->assertSame(2, $sent);
    }
}
