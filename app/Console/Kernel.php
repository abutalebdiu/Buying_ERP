<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        // FUN-01: `test:email` and `test:smstest` take a required {job} (a history id), so scheduling them
        // bare made every run fail. A send is dispatched when the admin presses Send; nothing to poll.

        // needs the server's cron / Task Scheduler to run `schedule:run`
        // The old `db:backup` (mysqldump at 13:00) is no longer scheduled: the nightly backup is `erp:backup --if-due`
        // in routes/console.php, with its time, number to keep and second copy set on the Backups page.

    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
