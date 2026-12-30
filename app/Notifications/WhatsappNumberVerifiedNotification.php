<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Nomor WhatsApp karyawan berhasil diverifikasi (OTP) — masuk ke notifikasi HR & super_admin. */
class WhatsappNumberVerifiedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $employeeName,
        private readonly string $employeeCode,
        private readonly ?int $employeeId,
        private readonly string $newPhone,
        private readonly ?string $oldPhone,
    ) {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $body = "{$this->employeeName} ({$this->employeeCode}) memverifikasi nomor WhatsApp {$this->newPhone}."
            .($this->oldPhone && $this->oldPhone !== $this->newPhone ? " Nomor diganti dari {$this->oldPhone}." : '');

        return [
            'key' => 'wa-verified-'.$this->employeeId.'-'.now()->timestamp,
            'title' => 'Nomor WhatsApp diverifikasi',
            'body' => $body,
            'url' => $this->employeeId ? route('admin.employees.show', $this->employeeId) : null,
            'phone' => $this->newPhone,
            'previous_phone' => $this->oldPhone,
        ];
    }
}
