<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;

class SyncSchedulerUnlockCommand extends Command
{
    protected $signature = 'sync:scheduler-unlock';

    protected $description = 'Bersihkan kunci scheduler sync yang tertinggal saat proses dihentikan paksa';

    public function handle(Schedule $schedule): int
    {
        $dibersihkan = 0;

        foreach ($schedule->events() as $event) {
            if (! str_contains((string) $event->command, 'sync:') || ! $event->mutex) {
                continue;
            }

            if (! $event->mutex->exists($event)) {
                continue;
            }

            $event->mutex->forget($event);
            $dibersihkan++;
        }

        $this->info("Kunci scheduler sync dibersihkan: {$dibersihkan}.");

        return self::SUCCESS;
    }
}
