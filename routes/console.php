<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| The schedule (design 7.16). On the server, one cron line runs it every minute:
|   * * * * * cd /path/to/buying_erp && php artisan schedule:run >> /dev/null 2>&1
| Each command checks its own settings (Security & System > Backups, Dashboard & Reports > Report Schedules).
*/
\Illuminate\Support\Facades\Schedule::command('erp:send-reports')->everyFiveMinutes()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('erp:backup --if-due')->everyFiveMinutes()->withoutOverlapping();
// Heartbeat for the go-live check and System Health page: proves the cron line runs.
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Support\GoLive::beat())->everyMinute()->name('erp-heartbeat');
