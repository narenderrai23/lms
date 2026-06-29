# Installing Redis on Windows Server

This LMS uses **Redis** for three things (see `.env`):

```env
SESSION_DRIVER=redis      # user sessions
QUEUE_CONNECTION=redis    # background jobs (media conversions, PDF rasterization, etc.)
CACHE_STORE=redis         # application cache
```

If Redis is not running, the app will throw connection errors on almost every
request. This guide covers installing Redis on a Windows Server host.

> **Note:** Redis is not officially built for Windows. The recommended production
> approach is **Memurai** (a native Windows port maintained for production use) or
> running Redis under **WSL2**. The classic Microsoft/MSOpenTech build is fine for
> dev/staging but is old (3.x) and unmaintained. Pick the option that matches your
> environment below.

---

## Option A — Memurai (recommended for Windows Server production)

Memurai is a drop-in, Redis-compatible server built natively for Windows and runs
as a proper Windows Service.

1. Download the installer from <https://www.memurai.com/get-memurai>.
2. Run the `.msi` and accept the defaults. It installs and starts a Windows
   Service named **Memurai** listening on `127.0.0.1:6379`.
3. Verify it is running:
   ```powershell
   Get-Service Memurai
   memurai-cli ping        # → PONG
   ```

That's it — the defaults already match this project's `.env`
(`REDIS_HOST=127.0.0.1`, `REDIS_PORT=6379`).

---

## Option B — Redis on WSL2 (good for dev / modern servers)

If the server has WSL2, you get an up-to-date, native Linux Redis.

1. Install WSL2 (run in an elevated PowerShell, then reboot):
   ```powershell
   wsl --install
   ```
2. Open the Ubuntu shell and install Redis:
   ```bash
   sudo apt update
   sudo apt install -y redis-server
   ```
3. Start it and confirm:
   ```bash
   sudo service redis-server start
   redis-cli ping          # → PONG
   ```
4. WSL2 forwards `localhost` to Windows, so `REDIS_HOST=127.0.0.1` works from the
   PHP app on the Windows side. To survive reboots, enable systemd in
   `/etc/wsl.conf` (`[boot] systemd=true`) or start the service from a Task
   Scheduler entry at logon.

---

## Option C — Native Windows build (dev / staging only)

1. Download a Windows release `.zip` or `.msi`, e.g. from
   <https://github.com/tporadowski/redis/releases> (maintained 5.x fork).
2. If using the `.msi`, it registers a Windows Service automatically. For the
   `.zip`, extract to e.g. `C:\Redis` and register the service manually:
   ```powershell
   cd C:\Redis
   .\redis-server.exe --service-install redis.windows.conf
   .\redis-server.exe --service-start
   ```
3. Verify:
   ```powershell
   C:\Redis\redis-cli.exe ping     # → PONG
   ```

---

## Configure the app

The project `.env` already points at a local Redis with the phpredis client:

```env
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_SESSION_DB=2
```

### PHP Redis extension

`REDIS_CLIENT=phpredis` requires the native PHP extension. On Windows:

1. Find your PHP version and thread-safety: `php -i | findstr "PHP Version"` and
   check for "Thread Safety".
2. Download the matching `php_redis.dll` from
   <https://pecl.php.net/package/redis/> (or the windows.php.net builds) — version
   and TS/NTS must match your `php.exe`.
3. Drop the DLL into PHP's `ext\` directory and add to `php.ini`:
   ```ini
   extension=redis
   ```
4. Restart PHP / the web server and confirm:
   ```powershell
   php -m | findstr redis
   ```

> Alternative: if you can't install the extension, set `REDIS_CLIENT=predis` and
> run `composer require predis/predis`. Predis is pure PHP (no extension) but
> slower — phpredis is preferred for production.

### Set a password (recommended for any networked host)

If Redis is reachable beyond localhost, set `requirepass` in the Redis/Memurai
config and update `.env`:

```env
REDIS_PASSWORD=your-strong-password
```

---

## Start the queue worker

Because `QUEUE_CONNECTION=redis`, queued jobs (media conversions, PDF flipbook
rasterization, emails) only run when a worker is running. On Windows Server, run
it as a service via NSSM or Task Scheduler:

```powershell
php artisan queue:work --queue=default --tries=3
```

For a managed, auto-restarting worker, wrap the command with
[NSSM](https://nssm.cc/) so it survives reboots and crashes.

---

## Verify end-to-end

```powershell
# 1. Redis answers
redis-cli ping                      # PONG   (or memurai-cli ping)

# 2. Laravel can reach it
php artisan tinker
>>> Cache::put('ping', 'ok', 60); Cache::get('ping');   # "ok"

# 3. Sessions / cache config is loaded
php artisan config:clear
```

If `Cache::get('ping')` returns `"ok"`, the app is talking to Redis correctly.

---

## Troubleshooting

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| `Connection refused [tcp://127.0.0.1:6379]` | Redis service not running | Start the Memurai/Redis service |
| `Class "Redis" not found` | phpredis extension missing | Install `php_redis.dll` or switch to `predis` |
| Jobs never process | No queue worker running | Start `php artisan queue:work` (see above) |
| Sessions lost on every request | Wrong DB / Redis flushed | Check `REDIS_SESSION_DB` and that Redis persists |
| `NOAUTH Authentication required` | Server has a password, `.env` doesn't | Set `REDIS_PASSWORD` |
