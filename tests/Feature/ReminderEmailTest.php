<?php

namespace Tests\Feature;

use App\Notifications\CutoffReminderNotification;
use App\Notifications\MissingPunchNotification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Pengingat ikut dikirim lewat email hanya saat App Password SMTP sudah diisi. */
class ReminderEmailTest extends TestCase
{
    private function user(): User
    {
        return new User(['name' => 'Budi', 'email' => 'budi@test.id']);
    }

    public function test_email_channel_is_off_without_smtp_password(): void
    {
        config(['mail.mailers.smtp.password' => null]);

        $this->assertSame(['database'], (new MissingPunchNotification('k', Carbon::parse('2026-12-03'), ['pulang']))->via($this->user()));
        $this->assertSame(['database'], (new CutoffReminderNotification('k', Carbon::parse('2026-12-25'), 3, 2))->via($this->user()));
    }

    public function test_email_channel_is_on_when_smtp_password_is_set(): void
    {
        config(['mail.mailers.smtp.password' => 'app-password-test']);

        $this->assertSame(['database', 'mail'], (new MissingPunchNotification('k', Carbon::parse('2026-12-03'), ['pulang']))->via($this->user()));
        $this->assertSame(['database', 'mail'], (new CutoffReminderNotification('k', Carbon::parse('2026-12-25'), 3, 2))->via($this->user()));
    }

    public function test_missing_punch_email_has_subject_and_correction_link(): void
    {
        $mail = (new MissingPunchNotification('k', Carbon::parse('2026-12-03'), ['pulang']))->toMail($this->user());

        $this->assertSame('Absen 03 Des belum lengkap', $mail->subject);
        $this->assertSame('Halo Budi,', $mail->greeting);
        $this->assertStringContainsString('tipe=check_out', $mail->actionUrl);
    }
}
