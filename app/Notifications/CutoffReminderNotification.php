<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Pengingat ke admin sebelum cut-off payroll, selama masih ada absen tanpa Work Off. */
class CutoffReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $key,
        private readonly Carbon $cutoff,
        private readonly int $daysLeft,
        private readonly int $count,
    ) {
    }

    /** @return list<string> Email ikut dikirim hanya jika App Password SMTP sudah diisi. */
    public function via(object $notifiable): array
    {
        return config('mail.mailers.smtp.password') ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($data['title'])
            ->greeting('Halo '.$notifiable->name.',')
            ->line($data['body']);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'key' => $this->key,
            'title' => "Cut-off {$this->cutoff->translatedFormat('d M')} tinggal {$this->daysLeft} hari",
            'body' => "{$this->count} absen belum lengkap (tanpa Work Off) di periode ini. Lengkapi lewat Persetujuan Absensi dengan filter Lupa Work Off.",
            'url' => null,
        ];
    }
}
