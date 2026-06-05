# Redis Usage Analysis — Where Redis Is (and Should Be) Used

> **Project:** `laravel-starter` (Laravel 13, modular LMS — Courses with Vimeo video, Enrollments, Centers, Students, Trainers)
> **Audited:** 2026-06-03, against the live codebase **and** the running Redis instance (Redis 3.0.504, predis client).
> **Purpose:** an evidence-based map of every place Redis is used today, every place it *should* be, and the exact wiring for each — with file/line references you can click.

---

## 0. Current State at a Glance

Redis is now the backbone of caching **and** sessions. Logical databases are deliberately split:

| Redis DB | Connection (`config/database.php`) | Holds | Driven by |
|----------|-------------------------------------|-------|-----------|
| **DB 0** | `default` | App data, **queue**, **cache locks** | `REDIS_DB=0` |
| **DB 1** | `cache` | Application cache, rate-limit counters, OTP codes | `REDIS_CACHE_DB=1` |
| **DB 2** | `sessions` | User session store | `REDIS_SESSION_DB=2` |

Current `.env`:
```ini
CACHE_STORE=redis            # ✅ cache on Redis (DB 1)
SESSION_DRIVER=redis         # ✅ sessions on Redis (DB 2)
SESSION_CONNECTION=sessions
QUEUE_CONNECTION=sync        # ⚠️ still synchronous — see §2
BROADCAST_CONNECTION=log     # ⚠️ no realtime transport — see §8
REDIS_CLIENT=predis
```

There is also a **Redis Management dashboard** in the admin panel — [RedisDashboardController](../app/Http/Controllers/Backend/RedisDashboardController.php) → `Admin → Backup & Logs → Redis` (`/admin/redis`): server health (memory, hit rate, ops/sec, uptime), per-DB key counts, and guarded maintenance (ping, flush-cache, flush-sessions). Use it to observe the effects of everything below.

---

## 1. Priority Map

| # | Use case | Where in code | Status | Priority |
|---|----------|---------------|--------|----------|
| 1 | **Session store** | `SESSION_DRIVER=redis` → DB 2 | ✅ **Done** (verified live) | — |
| 2 | **Cache store** (default) | `CACHE_STORE=redis` → DB 1 | ✅ **Done** | — |
| 3 | **OTP codes** | [HandlesOtpLogin](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php#L65) | ✅ **Done** | — |
| 4 | **Rate limiting** (login/OTP/reset) | [LoginController](../app/Http/Controllers/Auth/LoginController.php#L67), [Center LoginController](../Modules/Center/Http/Controllers/Auth/LoginController.php#L48), [ForgotPasswordController](../app/Http/Controllers/Auth/ForgotPasswordController.php#L29) | ✅ on Redis (via cache) — **lock it in** | 🟢 §4 |
| 5 | **Settings cache** | [Setting::all()](../Modules/Settings/Models/Setting.php#L156) | ✅ **Done** | — |
| 6 | **Roles/permissions cache** (version-keyed) | [UserPresenter](../app/Models/Presenters/UserPresenter.php#L53-L107), [UserController](../app/Http/Controllers/Backend/UserController.php#L203) | ✅ on Redis — **1 caveat** | 🟡 §5 |
| 7 | **Module statuses cache** | [ModuleManagerServiceProvider](../app/Providers/ModuleManagerServiceProvider.php#L88) | ✅ **Done** | — |
| 8 | **Queue driver** (async email) | [UserAccountCreated](../app/Notifications/UserAccountCreated.php) | ⚠️ `sync` — **switch to redis** | 🔴 **P0** §2 |
| 9 | **Cache locks** for idempotent ops | config ready ([cache.php](../config/cache.php#L76)) | available, unused — adopt where needed | 🟡 §6 |
| 10 | **DataTable / dashboard count caching** | [EnrollmentsController](../Modules/Course/Http/Controllers/Backend/EnrollmentsController.php), [RegionalsController](../Modules/Center/Http/Controllers/Backend/RegionalsController.php) | raw queries per request | 🟡 §7 |
| 11 | **Course catalog read model** | [Portal\CoursesController](../Modules/Course/Http/Controllers/Portal/CoursesController.php) | Eloquent per request | 🟡 §7 |
| 12 | **Broadcasting** (realtime UI) | `BROADCAST_CONNECTION=log` | unused — future | 🔵 §8 |

> **Removed since the prior audit:** self-hosted **HLS video streaming** (transcoding + per-segment watch tracking). Videos are now **Vimeo embeds**, so the former "P0 — HLS segment write storm" finding no longer exists. Single-file streaming of uploaded audio/PDF/notes remains ([ContentStreamController](../Modules/Course/Http/Controllers/Portal/ContentStreamController.php)).

---

## 2. 🔴 P0 — Queue Driver (still synchronous)

### Evidence
```ini
QUEUE_CONNECTION=sync          # .env
```
```php
'default' => env('QUEUE_CONNECTION', 'sync'),   // config/queue.php:16
```
[UserAccountCreated](../app/Notifications/UserAccountCreated.php) implements `ShouldQueue`, but with `sync` it runs **inline in the request** — sending the account-created email blocks the HTTP response that created the user. The dedicated `redis` queue block already exists in `config/queue.php` (L66–71) and points at the `default` connection (DB 0). Predis is installed.

> Note: the heavy transcode job (`TranscodeContentToHls`) that previously made this urgent has been **removed** with HLS. The remaining queued work is notifications/email — still worth moving off `sync`, but the blast radius is smaller now, hence P0-but-light.

### What to do (config only)
```ini
QUEUE_CONNECTION=redis
REDIS_QUEUE=default
REDIS_QUEUE_RETRY_AFTER=90
```
Run a worker:
```bash
php artisan queue:work redis --tries=3
```
**Why Redis over the `database` queue:** blocking pops instead of polling, far cheaper enqueue/dequeue, no extra write contention on MySQL, and it's the only driver Laravel Horizon supports if you later want a dashboard.

After switching, the **Redis dashboard's DB 0 key count** will reflect queued/processing jobs — a built-in way to watch the queue depth.

---

## 3. ✅ Sessions, Cache, OTP — Done (confirmed against live Redis)

- **Sessions** → `redis` on **DB 2** (`sessions` connection). Verified: a session write round-tripped and the key appeared in DB 2. TTL = `SESSION_LIFETIME` (120 min) via native key expiry — no GC sweep job needed.
- **Cache** → `redis` on **DB 1**. Live key count confirmed (11 keys at audit time).
- **OTP** ([HandlesOtpLogin:65](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php#L65)) → `Cache::put(..., now()->addMinutes(10))`. Short-lived secret with TTL auto-expiry — a textbook Redis fit. ✅

The **isolated-DB split is the key design decision**: flushing cache (DB 1) can't wipe sessions (DB 2) or the queue (DB 0). The Redis dashboard's "Clear Sessions" / "Flush Cache" actions are scoped per-DB precisely to preserve this — never `FLUSHALL`.

---

## 4. 🟢 Rate Limiting — Lock In the Dependency

### Evidence (already on Redis, implicitly)
```php
// app/Http/Controllers/Auth/LoginController.php
RateLimiter::tooManyAttempts($this->throttleKey($request), 5);   // L67
RateLimiter::hit($this->throttleKey($request));                  // L49
RateLimiter::clear($this->throttleKey($request));                // L59

// Modules/Center/Http/Controllers/Auth/LoginController.php  L48,55
// app/Http/Controllers/Auth/ForgotPasswordController.php     L29,38
// app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php     L162
```
`RateLimiter` uses the **default cache store**, which is `redis` — so login, Center-login, OTP, and password-reset throttling **already run on Redis** (atomic `INCR` + TTL, exactly right).

### Risk to close
This correctness is **implicit**: if `CACHE_STORE` is ever flipped to `array`/`file`, throttling silently degrades to per-process and becomes useless. Either (a) document that throttling depends on `CACHE_STORE=redis`, or (b) pin a dedicated limiter store so a `cache:clear` also can't reset active throttle windows. No code change required today — this is a guardrail.

---

## 5. 🟡 Roles & Permissions Cache — Solid, One Caveat

### Evidence — a well-built version-keyed cache
```php
// app/Models/Presenters/UserPresenter.php  (L53-107)
$lastUpdated = Cache::get('spatie_permissions_last_updated', 'never');
$cacheKey = 'permissions_user_'.$this->id.'_'.$lastUpdated;   // version in the key
return Cache::rememberForever($cacheKey, fn () => $this->permissions()->get());
```
The version token (`spatie_permissions_last_updated`) is bumped on role/permission writes ([RolesController:233,290](../app/Http/Controllers/Backend/UserController.php)), so a change instantly invalidates **every** per-user key by rotating the key suffix — elegant, and a great Redis fit (lots of `rememberForever` reads, cheap invalidation). [UserController](../app/Http/Controllers/Backend/UserController.php#L203) caches `roles_with_permissions` / `permissions_list` the same way.

### Caveat — `rememberForever` + LRU eviction
These are `forever` keys on the **cache DB (DB 1)**. If Redis is ever configured with an `allkeys-lru`/`volatile-lru` `maxmemory-policy`, forever keys **can be evicted** under memory pressure (the dashboard surfaces `evicted_keys` and the active policy — watch them). That's *safe* here (a miss just re-queries), but if you split cache onto its own instance, keep its policy `noeviction` or accept the re-query cost. The old per-version keys (`*_user_*_<oldtimestamp>`) are **never explicitly deleted** — they just go stale and rely on eviction/TTL. With `noeviction` they accumulate; a periodic prune or a TTL on these keys would bound that.

---

## 6. 🟡 Cache Locks — Available, Adopt Where Idempotency Matters

`config/cache.php:76` already sets `'lock_connection' => 'default'` (DB 0), so `Cache::lock()` is atomic over Redis out of the box — but nothing uses it yet. Reach for it on any "exactly once" operation that two requests/workers could race, e.g. bulk imports, report generation, or a future re-sync job:
```php
Cache::lock("import:students:{$batchId}", 300)->get(function () {
    // runs on exactly one worker
});
```
**Why Redis:** atomic, auto-expiring locks shared across all processes — the `database` lock store works but contends on MySQL.

---

## 7. 🟡 Read-Model Caching (incremental wins)

### Dashboard / DataTable counts
Backend list controllers ([EnrollmentsController](../Modules/Course/Http/Controllers/Backend/EnrollmentsController.php), [RegionalsController](../Modules/Center/Http/Controllers/Backend/RegionalsController.php) with `withCount`, [RolesController](../app/Http/Controllers/Backend/RolesController.php)) recompute counts on every render. Wrap tolerant-of-staleness numbers in a short TTL:
```php
$stats = Cache::remember('dash:enrollments:stats', now()->addSeconds(60), fn () => [...]);
```

### Course catalog / detail tree
[Portal\CoursesController](../Modules/Course/Http/Controllers/Portal/CoursesController.php) loads course → modules → contents on every student visit — read-heavy, write-rare:
```php
$course = Cache::remember("course:tree:{$id}", now()->addHour(),
    fn () => Course::with('modules.contents')->findOrFail($id));
// invalidate on course/module/content saved|deleted:
Cache::forget("course:tree:{$id}");
```
**Why Redis:** turns a multi-join eager-load into one O(1) read; cheap key invalidation on the rare write keeps it correct.

---

## 8. 🔵 Future — Broadcasting

```ini
BROADCAST_CONNECTION=log        # no realtime transport today
```
No `ShouldBroadcast` events exist yet. If you add realtime UI (e.g. live enrollment notifications, "new content published" toasts, presence), Redis is the pub/sub transport — directly, or backing **Laravel Reverb**. Not needed until such a feature lands.

---

## 9. Configuration Reference

```ini
# Cache (DB 1) — done
CACHE_STORE=redis
REDIS_CACHE_DB=1

# Sessions (DB 2) — done
SESSION_DRIVER=redis
SESSION_CONNECTION=sessions
REDIS_SESSION_DB=2

# Queue (DB 0) — TODO: switch from sync, run a worker
QUEUE_CONNECTION=redis
REDIS_QUEUE=default
REDIS_QUEUE_RETRY_AFTER=90

# Connection
REDIS_CLIENT=predis          # phpredis (C ext) is faster under load if installable
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0                   # default: app / queue / locks
```

**Operational notes**
- Keep the **3-DB split** intact (0 = app/queue/locks, 1 = cache, 2 = sessions) so flushes stay isolated. The Redis dashboard enforces per-DB flushes for exactly this reason.
- `maxmemory-policy`: if cache, sessions, and queue share one instance, prefer **`noeviction`** (don't let sessions/queue get evicted). If you split cache onto its own instance, `allkeys-lru` is fine there — but note the `rememberForever` keys in §5.
- `phpredis` outperforms `predis` under load — consider switching `REDIS_CLIENT` in production once the extension is available.
- Watch `evicted_keys` and `hit_rate` on the **Redis dashboard** (`/admin/redis`) — a rising eviction count or falling hit rate signals memory pressure.

---

## 10. Recommended Next Steps (in order)

1. **`QUEUE_CONNECTION=redis` + `php artisan queue:work`** — the only remaining "wrong driver." Config + a worker process. (§2)
2. **Document the rate-limit ↔ `CACHE_STORE=redis` dependency** (or pin a limiter store). (§4)
3. **Bound the permission cache** — add a TTL or periodic prune for stale version-keyed keys; confirm the eviction policy. (§5)
4. **Add read-model caching** for course trees and dashboard counts. (§7)
5. **Broadcasting** — only when a realtime feature is on the roadmap. (§8)

---

*Generated from a code-level audit of this repository against the running Redis instance. File references are clickable and point at the exact lines analyzed. The live counterpart of this analysis is the Redis dashboard at `/admin/redis`.*
