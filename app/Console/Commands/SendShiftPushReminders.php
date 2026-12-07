<?php

namespace App\Console\Commands;

use App\Services\ShiftPushReminderService;
use Illuminate\Console\Command;

/** Dijalankan tiap menit: pengingat push 5 menit sebelum dan sesudah jam masuk. */
class SendShiftPushReminders extends Command
{
    protected $signature = 'attendance:shift-push';

    protected $description = 'Kirim push pengingat jam masuk (5 menit sebelum dan sesudah)';

    public function handle(ShiftPushReminderService $service): int
    {
        $this->info('Pengingat jam masuk terkirim: '.$service->run(now()));

        return self::SUCCESS;
    }
}
