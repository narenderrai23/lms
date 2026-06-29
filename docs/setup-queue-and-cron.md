# Setting up the Queue Worker & Scheduler (Cron)

This LMS needs two background processes running on every host:

1. **A queue worker** — processes background jobs (course PDF → flipbook
   rasterization, image thumbnails, queued notifications). Without it, queued
   work never runs.
2. **The scheduler** — fires Laravel's `schedule:run` every minute so time-based
   tasks (backups, cleanups, monitoring) execute.

The setup differs per OS. Follow the guide for your host:

- 🐧 **Linux** (Supervisor + crontab) → [setup-queue-and-cron-linux.md](setup-queue-and-cron-linux.md)
- 🪟 **Windows Server** (NSSM + Task Scheduler) → [setup-queue-and-cron-windows.md](setup-queue-and-cron-windows.md)

> Redis must be running first (`QUEUE_CONNECTION=redis`). See
> [install-redis-windows.md](install-redis-windows.md).

## The one thing not to miss

The course PDF → flipbook job (`Modules\Course\Jobs\ConvertPdfToImages`) can run
up to **30 minutes**, so the worker must be started with **`--timeout=1800`** (or
higher) on every platform — otherwise long conversions get killed mid-run.
