# Setting up the Queue Worker & Scheduler (Cron) — Linux

This LMS needs two background processes running on every host:

1. **A queue worker** — processes background jobs. Without it, queued work never
   runs.
2. **The scheduler (cron)** — fires Laravel's `schedule:run` every minute so
   time-based tasks (backups, cleanups, monitoring) execute.

> Windows Server instructions: [setup-queue-and-cron-windows.md](setup-queue-and-cron-windows.md).
> Redis is required first (`QUEUE_CONNECTION=redis`) — see
> [install-redis-windows.md](install-redis-windows.md) for the concepts.

## Automated setup

Instead of the manual steps below, run the bundled script (idempotent, safe to
re-run):

```bash
sudo ./setup-queue-cron.sh
```

It runs pre-flight checks (Redis, `.env`, failed-jobs migration), installs the
Supervisor worker, and adds the scheduler cron entry. A full copy of its output
(errors included) is saved to `./setup-queue-cron.txt` (override with `--log`).
Other options: `--php`, `--user`, `--queue`, `--timeout`, `--workers`,
`--no-supervisor`, `--no-cron` (`--help` for details). The rest of this page
documents what it does and how to do it by hand.

---

## Why the queue worker is mandatory here

These features dispatch **queued jobs** and silently do nothing until a worker is
running:

| Feature | Job / mechanism | Notes |
| --- | --- | --- |
| Course PDF → flipbook images | `Modules\Course\Jobs\ConvertPdfToImages` | Rasterizes uploaded PDFs to protected images. `timeout = 1800s`, `tries = 3`. Needs imagick + ghostscript on the host. |
| Course cover / image thumbnails | spatie/medialibrary conversions | Only queued when `QUEUE_CONVERSIONS_BY_DEFAULT=true`. With it `false` (current `.env`) conversions run in-request instead. |
| Notifications (e.g. account created) | `ShouldQueue` notifications | Emails/notifications are queued. |

Because `ConvertPdfToImages` can take up to 30 minutes, **the worker's
`--timeout` must be ≥ 1800** or long conversions get killed mid-run.

---

## 1. Queue worker

### Command

```bash
php artisan queue:work redis --queue=default --tries=3 --timeout=1800 --sleep=3 --max-time=3600
```

- `--timeout=1800` — must be ≥ the longest job timeout (`ConvertPdfToImages`).
- `--tries=3` — retry transient failures, then move to `failed_jobs`.
- `--max-time=3600` — worker exits cleanly every hour so memory is reclaimed; the
  process manager restarts it.

> Use `queue:work` (long-running, fast) in production — **not** `queue:listen`.
> After every deploy run `php artisan queue:restart` so workers pick up new code.

### Failed jobs table (one-time)

```bash
php artisan queue:failed-table   # only if the migration doesn't exist yet
php artisan migrate
```

Inspect / retry failures:

```bash
php artisan queue:failed
php artisan queue:retry all
```

### Keep it running with Supervisor

`/etc/supervisor/conf.d/lms-worker.conf`:

```ini
[program:lms-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/lms/artisan queue:work redis --queue=default --tries=3 --timeout=1800 --sleep=3 --max-time=3600
autostart=true
autorestart=true
stopwaitsecs=1830           ; > job timeout, so a running job isn't killed on restart
user=www-data
numprocs=1                  ; raise to run more workers in parallel
redirect_stderr=true
stdout_logfile=/var/www/lms/storage/logs/worker.log
stopasgroup=true
killasgroup=true
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start lms-worker:*
```

Restart after a deploy:

```bash
php artisan queue:restart
```

---

## 2. Scheduler (cron)

Laravel runs all scheduled tasks through a **single** cron entry that calls
`schedule:run` once a minute. Laravel itself decides which tasks are actually due.

```bash
crontab -e
```

Add:

```cron
* * * * * cd /var/www/lms && php artisan schedule:run >> /dev/null 2>&1
```

Verify it's wired up at any time:

```bash
php artisan schedule:list
```

### Where scheduled tasks are defined

This project is Laravel 11/12 style — define scheduled tasks in
`routes/console.php` (or `bootstrap/app.php` via `->withSchedule(...)`), e.g. to
enable database/file backups (spatie/laravel-backup is installed):

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('backup:monitor')->daily()->at('02:00');
```

The cron entry above must exist for any of these to fire — without it, no
scheduled task ever runs.

---

## Quick verification

```bash
# Redis reachable (worker depends on it)
redis-cli ping                      # PONG

# Worker is processing — dispatch a tiny job and watch it drain
php artisan queue:work redis --once # runs a single job then exits

# Scheduler list resolves
php artisan schedule:list

# After deploys
php artisan queue:restart
```

End-to-end test of the heavy path: upload a course PDF in the admin, then confirm
the worker log shows `ConvertPdfToImages` processed and the flipbook images
appear (no 404s on the page thumbnails).

---

## Troubleshooting

| Symptom | Cause | Fix |
| --- | --- | --- |
| Uploaded PDFs never become a flipbook | No worker running | Start the worker (Supervisor) |
| `ConvertPdfToImages` fails after ~60s | Worker `--timeout` too low | Use `--timeout=1800` (and Supervisor `stopwaitsecs=1830`) |
| Conversions fail with imagick/gs errors | Native deps missing | Install imagick + ghostscript; allow PDF in ImageMagick policy |
| Thumbnails 404 right after upload | Conversions queued but no worker | Start worker, or set `QUEUE_CONVERSIONS_BY_DEFAULT=true` only if a worker runs |
| Scheduled tasks never run | Cron entry missing | Add the `* * * * * … schedule:run` entry |
| Worker runs old code after deploy | Long-running process cached old classes | `php artisan queue:restart` on every deploy |
| Jobs pile up in Redis, never processed | Worker watching the wrong queue/connection | Match `--queue` / connection to what jobs are dispatched on (`default`) |
