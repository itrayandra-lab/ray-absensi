<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Hasil review pengajuan (setujui atau tolak) masuk ke daftar notifikasi karyawan (ikon lonceng). */
class SubmissionDecidedNotification extends Notification
{
    use Queueable;

    private const LABELS = [
        'correction' => 'Pengajuan koreksi absen',
        'trip' => 'Pengajuan dinas luar kota',
        'leave' => 'Pengajuan izin, cuti, atau sakit',
        'overtime' => 'Pengajuan lembur',
    ];

    public function __construct(
        private readonly string $type,
        private readonly int $submissionId,
        private readonly bool $approved,
        private readonly ?string $note,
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
        return [
            'key' => "submission-{$this->type}-{$this->submissionId}",
            'title' => (self::LABELS[$this->type] ?? 'Pengajuan').($this->approved ? ' disetujui' : ' ditolak'),
            'body' => $this->note ? "Catatan admin: {$this->note}" : 'Pengajuan Anda sudah diputuskan oleh admin.',
            'url' => route('pengajuan.index'),
        ];
    }
}