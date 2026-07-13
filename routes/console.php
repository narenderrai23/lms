<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Modules\Course\Jobs\SyncWatchHistoryJob;

/*
|--------------------------------------------------------------------------
| Console Commands
|--------------------------------------------------------------------------
*/

// Manual SMTP smoke test:  php artisan send-mail [recipient@example.com]
// Falls back to the configured "from" address so no personal address is shipped.
Artisan::command('send-mail {to? : Recipient email address}', function (?string $to = null) {
    $to ??= config('mail.from.address');

    if (empty($to)) {
        $this->error('No recipient given and mail.from.address is not configured.');

        return 1;
    }

    Mail::raw('Test email from '.config('app.name').' — your SMTP settings are working.', function ($message) use ($to) {
        $message->to($to)->subject(config('app.name').' · Test email');
    });

    $this->info("Test email sent to {$to}.");

    return 0;
})->purpose('Send a test email to verify SMTP settings');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
| Driven by a single cron / Task Scheduler entry that runs `schedule:run`
| every minute — see docs/setup-queue-and-cron.md. Times are in the app
| timezone (APP_TIMEZONE).
|
| Guards applied to every task:
|   • withoutOverlapping() — a slow run never collides with the next tick
|   • onOneServer()        — runs once even behind multiple app servers
|                            (needs a lock-capable cache; this app uses Redis)
|   • runInBackground()    — long tasks don't block the per-minute scheduler
*/

// Prune backups older than the retention window in config/backup.php.
Schedule::command('backup:clean')
    ->daily()->at('01:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

// Create a fresh database + files backup.
Schedule::command('backup:run')
    ->daily()->at('01:30')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

// Notify (per config/backup.php) if backups are missing, too old, or too large.
Schedule::command('backup:monitor')
    ->daily()->at('02:00')
    ->withoutOverlapping()
    ->onOneServer();

// Flush buffered video-watch heartbeats from Redis into MySQL. Queued onto
// Horizon each minute; the job itself is ShouldBeUnique so ticks never overlap.
// (For lower latency, switch to ->everyThirtySeconds() with a `schedule:work`
// daemon instead of the per-minute cron.)
Schedule::job(new SyncWatchHistoryJob)
    ->everyMinute()
    ->onOneServer();

// Watchdog: log a warning if the watch-sync backlog piles up (worker down).
Schedule::command('watch:health')
    ->everyFiveMinutes()
    ->onOneServer();
