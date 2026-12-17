<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LogoutAllUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_clears_all_sessions_and_remember_tokens(): void
    {
        $user = User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'remember_token' => 'token-lama']);
        DB::table('sessions')->insert(['id' => 'sesi-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->artisan('users:logout-all', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, DB::table('sessions')->count());
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_cancelled_confirmation_keeps_sessions(): void
    {
        $user = User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        DB::table('sessions')->insert(['id' => 'sesi-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->artisan('users:logout-all')->expectsConfirmation('Semua user yang sedang login akan keluar. Lanjutkan?', 'no')->assertSuccessful();

        $this->assertSame(1, DB::table('sessions')->count());
    }
}
