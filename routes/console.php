<?php

use App\Console\Commands\ExpireTrials;
use App\Support\Settings;
use Illuminate\Support\Facades\Schedule;

/*
| One cron entry runs everything (cPanel → Cron Jobs, every minute):
|   * * * * * /usr/local/bin/php /home/USER/socialxtra/artisan schedule:run >> /dev/null 2>&1
*/

// Heartbeat shown on Admin → System Health so admins can see cron is running.
Schedule::call(fn () => app(Settings::class)->set('system.cron_last_run', now()->toIso8601String()))
    ->name('cron-heartbeat')
    ->everyMinute();

// Shared hosting has no supervisor, so drain the database queue from cron.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command(ExpireTrials::class)->hourly();
Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('model:prune')->daily();
