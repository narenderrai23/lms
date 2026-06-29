# Setting up the Queue Worker & Scheduler (Cron) — Windows Server

This LMS needs two background processes running on every host:

1. **A queue worker** — processes background jobs. Without it, queued work never
   runs.
2. **The scheduler** — fires Laravel's `schedule:run` every minute so time-based
   tasks (backups, cleanups, monitoring) execute. On Windows this is a Task
   Scheduler entry (the equivalent of cron).

> Linux instructions: [setup-queue-and-cron-linux.md](setup-queue-and-cron-linux.md).
> Redis is required first (`QUEUE_CONNECTION=redis`) — see
> [install-redis-windows.md](install-redis-windows.md).

Paths below assume a wamp install at `C:\wamp64\www\lms` with PHP at
`C:\wamp64\bin\php\php8.5\php.exe`. Adjust to your actual PHP version/path.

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

```bat
php artisan queue:work redis --queue=default --tries=3 --timeout=1800 --sleep=3 --max-time=3600
```

- `--timeout=1800` — must be ≥ the longest job timeout (`ConvertPdfToImages`).
- `--tries=3` — retry transient failures, then move to `failed_jobs`.
- `--max-time=3600` — worker exits cleanly every hour so memory is reclaimed; the
  service manager restarts it.

> Use `queue:work` (long-running, fast) in production — **not** `queue:listen`.
> After every deploy run `php artisan queue:restart` so workers pick up new code.

### Failed jobs table (one-time)

```bat
php artisan queue:failed-table   :: only if the migration doesn't exist yet
php artisan migrate
```

Inspect / retry failures:

```bat
php artisan queue:failed
php artisan queue:retry all
```

### Keep it running as a Windows service (NSSM)

`php artisan queue:work` is not a Windows service on its own. Wrap it with
[NSSM](https://nssm.cc/) so it auto-starts and restarts on crash/reboot:

```powershell
nssm install LmsQueueWorker "C:\wamp64\bin\php\php8.5\php.exe" ^
  "C:\wamp64\www\lms\artisan queue:work redis --queue=default --tries=3 --timeout=1800 --sleep=3 --max-time=3600"
nssm set LmsQueueWorker AppDirectory "C:\wamp64\www\lms"
nssm set LmsQueueWorker AppStdout "C:\wamp64\www\lms\storage\logs\worker.log"
nssm set LmsQueueWorker AppStderr "C:\wamp64\www\lms\storage\logs\worker.log"
nssm set LmsQueueWorker AppExit Default Restart
nssm start LmsQueueWorker
```

Manage the service:

```powershell
nssm restart LmsQueueWorker     :: after every deploy
nssm status LmsQueueWorker
nssm stop LmsQueueWorker
```

> Alternative without NSSM: a Task Scheduler task set to run the same
> `queue:work` command "At startup" with "Restart on failure". NSSM is more
> reliable for a crash-looping long-running process, so it's preferred.

---

## 2. Scheduler (Task Scheduler)

Laravel runs all scheduled tasks through a **single** entry that calls
`schedule:run` once a minute. Laravel itself decides which tasks are actually due.

Create a task that runs every minute:

```powershell
schtasks /create /tn "LMS Scheduler" /sc minute /mo 1 ^
  /tr "C:\wamp64\bin\php\php8.5\php.exe C:\wamp64\www\lms\artisan schedule:run" ^
  /ru SYSTEM
```

Notes:
- Run as `SYSTEM` (or a service account) so it works without an interactive
  login.
- In the Task Scheduler GUI, set **Start in** to `C:\wamp64\www\lms` if the task
  can't find the app, and tick "Run whether user is logged on or not".

Verify it's wired up at any time:

```bat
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

The Task Scheduler entry above must exist for any of these to fire — without it,
no scheduled task ever runs.

---

## Quick verification

```bat
:: Redis reachable (worker depends on it)
redis-cli ping                      :: PONG  (or memurai-cli ping)

:: Worker is processing — run a single job then exit
php artisan queue:work redis --once

:: Scheduler list resolves
php artisan schedule:list

:: After deploys
php artisan queue:restart
```

End-to-end test of the heavy path: upload a course PDF in the admin, then confirm
`storage\logs\worker.log` shows `ConvertPdfToImages` processed and the flipbook
images appear (no 404s on the page thumbnails).

---

## Troubleshooting

| Symptom | Cause | Fix |
| --- | --- | --- |
| Uploaded PDFs never become a flipbook | No worker running | Start the worker service (NSSM) |
| `ConvertPdfToImages` fails after ~60s | Worker `--timeout` too low | Use `--timeout=1800` |
| Conversions fail with imagick/gs errors | Native deps missing | Install imagick + ghostscript; allow PDF in ImageMagick policy |
| Thumbnails 404 right after upload | Conversions queued but no worker | Start worker, or set `QUEUE_CONVERSIONS_BY_DEFAULT=true` only if a worker runs |
| Scheduled tasks never run | Task Scheduler entry missing/disabled | Re-create the "LMS Scheduler" task; ensure it's enabled |
| Worker runs old code after deploy | Long-running process cached old classes | `nssm restart LmsQueueWorker` (or `php artisan queue:restart`) |
| Jobs pile up in Redis, never processed | Worker watching the wrong queue/connection | Match `--queue` / connection to what jobs are dispatched on (`default`) |
| Task runs but "cannot find artisan" | Wrong working directory | Set Task Scheduler **Start in** to `C:\wamp64\www\lms` |
