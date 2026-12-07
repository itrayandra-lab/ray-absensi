<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lupa password: minta link lewat email, lalu atur password baru. */
class PasswordResetFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Budi', 'email' => 'budi@test.id', 'password' => 'password-lama', 'role' => User::ROLE_EMPLOYEE,
        ]);
    }

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Lupa password?');
    }

    public function test_reset_link_is_emailed_in_indonesian(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post(route('password.email'), ['email' => 'budi@test.id'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Atur ulang password Anda - Humora'
                && str_contains($mail->actionUrl, '/reset-password/');
        });
    }

    private function employeeUser(?string $email = 'budi@test.id'): User
    {
        $user = User::create(['name' => 'Budi', 'email' => $email, 'password' => 'password-lama', 'role' => User::ROLE_EMPLOYEE]);
        $company = \App\Models\Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        \App\Models\Employee::create([
            'employee_code' => '1234', 'name' => 'Budi', 'company_id' => $company->id, 'status' => 'Active', 'user_id' => $user->id,
        ]);

        return $user;
    }

    public function test_reset_link_can_be_requested_with_employee_id(): void
    {
        Notification::fake();
        $user = $this->employeeUser();

        $this->post(route('password.email'), ['email' => '1234'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unknown_employee_id_gets_error_without_sending(): void
    {
        Notification::fake();
        $this->employeeUser();

        $this->post(route('password.email'), ['email' => '9999'])->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_account_without_email_is_told_to_contact_hr(): void
    {
        Notification::fake();
        $this->employeeUser(null);

        $this->post(route('password.email'), ['email' => '1234'])
            ->assertSessionHasErrors(['email' => 'Akun ini belum punya email. Hubungi HR untuk mengisi email Anda.']);

        Notification::assertNothingSent();
    }

    public function test_unknown_email_gets_error_without_sending(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidakada@test.id'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_user_can_set_new_password_with_emailed_token(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->post(route('password.email'), ['email' => 'budi@test.id']);

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user, &$token) {
            preg_match('#/reset-password/([^?]+)#', $notification->toMail($user)->actionUrl, $m);
            $token = $m[1] ?? null;

            return true;
        });
        $this->assertNotNull($token);

        $this->post(route('password.store'), [
            'token' => $token, 'email' => 'budi@test.id',
            'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }
}
