<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Pengingat ke karyawan (H+1) bahwa Work On atau Work Off hari kerja kemarin tidak tercatat. */
class MissingPunchNotification extends Notification
{
    use Queueable;

    /** @param list<string> $missing 'masuk' dan/atau 'pulang' */
    public function __construct(
        private readonly string $key,
        private readonly Carbon $date,
        private readonly array $missing,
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
            ->line($data['body'])
            ->action('Buat pengajuan absen', $data['url']);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $type = count($this->missing) === 2 ? 'both' : ($this->missing[0] === 'masuk' ? 'check_in' : 'check_out');
        $what = implode(' dan ', $this->missing);

        return [
            'key' => $this->key,
            'title' => 'Absen '.$this->date->translatedFormat('d M').' belum lengkap',
            'body' => "Jam {$what} belum tercatat. Buat pengajuan absen sebelum batas waktu.",
            'url' => route('pengajuan.index', [
                'jenis' => 'koreksi',
                'tanggal' => $this->date->toDateString(),
                'tipe' => $type,
            ]),
        ];
    }
}
