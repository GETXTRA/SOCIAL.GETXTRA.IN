<?php

use App\Console\Commands\CheckSocialAccounts;
use App\Console\Commands\PublishDuePosts;
use App\Console\Commands\UpdateCommand;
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

// Publishing: start due posts, then the queue worker below publishes them.
Schedule::command(PublishDuePosts::class)->everyMinute()->withoutOverlapping(5);
Schedule::command(CheckSocialAccounts::class)->dailyAt('04:10');

// Shared hosting has no supervisor, so drain the database queue from cron.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);

// Software updates: check GitHub daily (installs only if auto-update is on),
// and finish any applied update in a fresh process with the new code.
Schedule::command(UpdateCommand::class, ['--check'])->dailyAt('03:30')->withoutOverlapping(30);
Schedule::command(UpdateCommand::class, ['--finalize'])->everyMinute()->withoutOverlapping(15);
Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::command('model:prune')->daily();
