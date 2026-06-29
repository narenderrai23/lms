# Scheduled Tasks & Automated Backups

This documents the production-ready scheduled tasks defined in
[`routes/console.php`](../routes/console.php) and what's required to run them.

> The scheduler only *defines* these tasks. They run only when the per-minute
> `schedule:run` entry exists on the host — see
> [setup-queue-and-cron.md](setup-queue-and-cron.md) (Linux / Windows variants).

---

## What runs, and when

All times are in the app timezone (`APP_TIMEZONE`, currently `Asia/Kolkata`).

| Time (daily) | Command | Purpose |
| --- | --- | --- |
| 01:00 | `backup:clean` | Prune backups older than the retention window in `config/backup.php`. |
| 01:30 | `backup:run` | Create a fresh **database + files** backup. |
| 02:00 | `backup:monitor` | Alert if backups are missing, too old, or too large. |

Backups are powered by **spatie/laravel-backup**; behaviour (what to back up,
where to store it, retention, notifications) is controlled by
[`config/backup.php`](../config/backup.php).

Verify the registered schedule any time:

```bash
php artisan schedule:list
```

---

## Why it's production-ready

Each task is guarded so it behaves correctly under real conditions:

- **`withoutOverlapping()`** — if a backup runs long, the next minute's
  `schedule:run` tick won't start a second, overlapping copy.
- **`onOneServer()`** — if the app is scaled to multiple servers all running the
  scheduler, the task executes on exactly one of them. This relies on an atomic
  cache lock; this app uses **Redis** (`CACHE_STORE=redis`), which supports it.
- **`runInBackground()`** (on `backup:clean` / `backup:run`) — long-running tasks
  don't block the per-minute scheduler from dispatching other due tasks.

> ⚠️ `onOneServer()` needs a lock-capable cache (Redis/Memcached/database). If you
> ever switch `CACHE_STORE` to `file` or `array`, drop `onOneServer()` or the
> lock won't be reliable.

---

## The `send-mail` test command

A manual SMTP smoke test (not scheduled):

```bash
php artisan send-mail                      # sends to mail.from.address
php artisan send-mail you@example.com      # sends to a specific address
```

It was hardened for production: the recipient is now an argument that falls back
to `mail.from.address` (no personal address is shipped in the repo), and it
returns proper exit codes.

---

## Requirements checklist (production)

For scheduled backups to actually succeed:

1. **Scheduler entry installed** — the `* * * * * … schedule:run` cron (Linux) or
   "LMS Scheduler" Task Scheduler entry (Windows). Without it nothing fires.
   See [setup-queue-and-cron.md](setup-queue-and-cron.md).
2. **Redis running** — required for `onOneServer()` locks and the app in general.
3. **`config/backup.php` configured:**
   - `backup.name` — distinguishes this app's backups.
   - `backup.source` — DB connection(s) and any file paths to include.
   - `backup.destination.disks` — where archives are written (e.g. `local`, S3);
     the disk must exist in `config/filesystems.php` and be writable.
   - `notifications` — set the mail address / Slack webhook so `backup:monitor`
     and failures actually reach someone.
4. **`mysqldump` available** — `backup:run` shells out to it for the DB dump.
   - Linux: install the MySQL client tools.
   - Windows: ensure `mysqldump.exe` is on `PATH`, or set `MYSQL_DUMP_BINARY_PATH`
     in `.env` to the wamp MySQL `bin` folder (consumed by the `mysql`
     connection's `dump.dump_binary_path` in `config/database.php`, e.g.
     `MYSQL_DUMP_BINARY_PATH="C:\wamp64\bin\mysql\mysql8.x\bin"`).
5. **Disk space** — enough headroom for the retention window of full backups.

---

## Verify backups work (without waiting for 01:30)

Run the chain manually once:

```bash
php artisan backup:run        # creates a backup now
php artisan backup:list       # shows stored backups + sizes
php artisan backup:monitor    # confirms health checks pass
php artisan backup:clean      # prunes per retention policy
```

If `backup:run` fails, the most common causes are a missing `mysqldump`, an
unconfigured/unwritable destination disk, or insufficient disk space — see the
error output and the requirements checklist above.

---

## Adding more scheduled tasks

Add them in [`routes/console.php`](../routes/console.php) using the same guards:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('your:command')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();
```

Then re-check with `php artisan schedule:list`. No cron change is needed — the
single per-minute entry dispatches every task you define here.
