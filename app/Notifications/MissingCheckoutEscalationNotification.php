<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Eskalasi ke admin: absen tanpa Work Off yang sudah lewat 2 hari dan belum diselesaikan karyawan. */
class MissingCheckoutEscalationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $key,
        public readonly int $count,
    ) {
    }

    /** @return list<string> */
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
            ->line($data['body'])
            ->action('Buka Persetujuan Absensi', route('admin.attendances.index', ['filter' => 'missing']));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'key' => $this->key,
            'title' => "Eskalasi: {$this->count} absen belum lengkap lebih dari 2 hari",
            'body' => "Karyawan belum melengkapi Work Off. Pilih tanggalnya di Persetujuan Absensi dengan filter Lupa Work Off, lalu hubungi karyawan yang bersangkutan.",
            'url' => route('admin.attendances.index', ['filter' => 'missing']),
        ];
    }
}
