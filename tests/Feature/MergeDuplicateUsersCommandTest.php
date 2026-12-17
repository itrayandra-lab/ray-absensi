<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MergeDuplicateUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    private function pair(): array
    {
        $base = User::create(['name' => 'SRI HARDIANA AZIZAH S.Ak', 'email' => null, 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $base->forceFill(['username' => '19008'])->save();
        $dup = User::create(['name' => 'SRI HARDIANA AZIZAH S.Ak', 'email' => 'azizahhardiana@gmail.com', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $dup->forceFill(['sso_sub' => 'sub-110'])->save();

        return [$base, $dup];
    }

    public function test_simulation_changes_nothing(): void
    {
        [$base, $dup] = $this->pair();

        $this->artisan('users:merge-duplicates')->assertSuccessful();

        $this->assertNull($base->fresh()->email);
        $this->assertSame('azizahhardiana@gmail.com', $dup->fresh()->email);
    }

    public function test_commit_moves_email_and_sso_sub_and_prefixes_old_email(): void
    {
        [$base, $dup] = $this->pair();

        $this->artisan('users:merge-duplicates', ['--commit' => true])->assertSuccessful();

        $this->assertSame('azizahhardiana@gmail.com', $base->fresh()->email);
        $this->assertSame('sub-110', $base->fresh()->sso_sub);
        $this->assertSame('old.azizahhardiana@gmail.com', $dup->fresh()->email);
        $this->assertNull($dup->fresh()->sso_sub);

        // Dijalankan lagi tidak mengubah apa pun
        $this->artisan('users:merge-duplicates', ['--commit' => true])->assertSuccessful();
        $this->assertSame('azizahhardiana@gmail.com', $base->fresh()->email);
        $this->assertSame('old.azizahhardiana@gmail.com', $dup->fresh()->email);
    }

    public function test_dry_run_with_commit_is_rejected(): void
    {
        $this->artisan('users:merge-duplicates', ['--dry-run' => true, '--commit' => true])->assertFailed();
    }
}
