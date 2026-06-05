# Login System — Analysis & How to Make It Fast

> **Project:** `laravel-starter` (Laravel, modular multi-guard app — Admin / Student / Trainer / Center)
> **Audited:** 2026-06-03, against the live codebase.
> **Scope:** the full sign-in path (password + OTP) across all four guards, what runs on each request, and the concrete changes that make it faster — ordered by impact.

---

## 0. How Login Works Today (the request path)

There are **four near-identical `LoginController`s**, one per guard, all sharing the OTP logic via the [`HandlesOtpLogin`](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php) trait:

| Guard | Controller |
|-------|-----------|
| `web` (Admin) | [app/Http/Controllers/Auth/LoginController.php](../app/Http/Controllers/Auth/LoginController.php) |
| `student` | [Modules/Student/.../Auth/LoginController.php](../Modules/Student/Http/Controllers/Auth/LoginController.php) |
| `trainer` | [Modules/Trainer/.../Auth/LoginController.php](../Modules/Trainer/Http/Controllers/Auth/LoginController.php) |
| `center` | [Modules/Center/.../Auth/LoginController.php](../Modules/Center/Http/Controllers/Auth/LoginController.php) |

### Password login — what executes on `POST .../login`

```
validate(email,password)
  → ensurePasswordLoginEnabled()      ─┐  Setting lookup (cached)
  → ensureIsNotRateLimited()           │  RateLimiter::tooManyAttempts → Redis
  → Auth::attempt([... 'status'=>1])   │  1 DB query + bcrypt verify
  → (admin only) event(UserLoginSuccess)
        → UpdateLoginData listener      │  ⚠ synchronous $user->save() + logger()
  → RateLimiter::clear()               │  Redis
  → session()->regenerate()            │  Redis (DB 2)
  → redirect(PanelRedirector→intended) ─┘
```

The expensive, **avoidable** work on this path is the post-login event listener and repeated settings lookups — not `Auth::attempt` itself (bcrypt is *supposed* to be slow; that's the security).

### OTP login — `sendOtp` → `verifyOtp`

[HandlesOtpLogin:65](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php#L65) stores a 4-digit code in cache for 10 min (Redis — good), then **sends the email inline** ([:245](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php#L245)) because `QUEUE_CONNECTION=sync`. The user waits for SMTP to round-trip before the "code sent" page renders.

---

## 1. Priority Map

| # | Finding | Where | Impact | Effort |
|---|---------|-------|--------|--------|
| 1 | Post-login listener does a **sync full-row save + log** on every login | [UpdateLoginData](../app/Listeners/Auth/UpdateLoginData.php) | 🔴 High | Low |
| 2 | OTP email sent **synchronously** (SMTP blocks the response) | [HandlesOtpLogin:245](../app/Http/Controllers/Auth/Concerns/HandlesOtpLogin.php#L245) | 🔴 High | Low (config) |
| 3 | Login-success event only fires for **admin**, not the 3 module guards | [LoginController:57](../app/Http/Controllers/Auth/LoginController.php#L57) | 🟡 Correctness | Low |
| 4 | `UserLoginSuccess` serializes the **entire request payload** | [UserLoginSuccess:30](../app/Events/Auth/UserLoginSuccess.php#L30) | 🟡 Med | Low |
| 5 | `LoginMethods` → `Setting::get` called 1–3×/login, each a collection scan | [LoginMethods](../app/Support/LoginMethods.php), [Setting::get](../Modules/Settings/Models/Setting.php#L46) | 🟡 Med | Low |
| 6 | `last_login` write uses `save()` (fires model events, updates `updated_at`) | [UpdateLoginData:22](../app/Listeners/Auth/UpdateLoginData.php#L22) | 🟢 Low | Low |
| 7 | bcrypt cost / hash driver not pinned for the host | `config/hashing.php` | 🟢 Tune | Low |
| 8 | Four duplicated controllers — maintenance cost, not speed | all four | 🔵 Refactor | Med |

---

## 2. 🔴 #1 — Move the post-login write off the request (biggest win)

### Evidence
```php
// app/Listeners/Auth/UpdateLoginData.php  — runs INLINE during the login request
$user->last_login = Carbon::now();
$user->last_ip    = $request['last_ip'] ?? '0.0.0.0';
$user->login_count += 1;
$user->save();                 // full-row UPDATE + model events + updated_at touch
logger('User Login Success...');
```
Because the listener is a plain class (not `ShouldQueue`) **and** `QUEUE_CONNECTION=sync`, this `save()` runs *before the redirect is sent*. Every login pays for: a DB write, all model boot/saving events, an `updated_at` bump, and a log write — synchronously.

### Fix A — make the listener queued (best once Redis queue is on)
```php
use Illuminate\Contracts\Queue\ShouldQueue;

class UpdateLoginData implements ShouldQueue
{
    public function handle(UserLoginSuccess $event): void { /* unchanged */ }
}
```
Requires `QUEUE_CONNECTION=redis` + a running `php artisan queue:work` (see #2). The login response returns immediately; the stats write happens on the worker.

### Fix B — if you keep it synchronous, make the write cheap
Replace the model `save()` with a targeted update that **skips model events and `updated_at`**:
```php
DB::table($user->getTable())
    ->where('id', $user->id)
    ->update([
        'last_login'  => now(),
        'last_ip'     => $request['last_ip'] ?? '0.0.0.0',
        'login_count' => DB::raw('login_count + 1'),
    ]);
```
This is a single indexed UPDATE with no event/observer overhead and no full-model hydration cost.

> **Recommended:** do **both** — Fix A for the queue, Fix B inside the handler so even the worker write is cheap.

---

## 3. 🔴 #2 — Stop sending OTP email inline

### Evidence
```ini
QUEUE_CONNECTION=sync          # .env  → Mail::send() blocks the request
```
```php
// HandlesOtpLogin.php:245
Mail::to($user->email)->send(new LoginOtpMail($code, $this->getRouteNamePrefix()));
```
With `sync`, the user stares at a spinner for the full SMTP handshake + send before the verify page appears. On a slow mail host this is seconds.

### Fix (config + queue the mailable)
1. Switch the queue driver (already wired in `config/queue.php`, Redis installed):
   ```ini
   QUEUE_CONNECTION=redis
   ```
   Run a worker: `php artisan queue:work redis --tries=3`.
2. Make the OTP mail queueable and use `queue()` instead of `send()`:
   ```php
   // LoginOtpMail implements ShouldQueue
   Mail::to($user->email)->queue(new LoginOtpMail($code, $this->getRouteNamePrefix()));
   ```
The code is already in Redis (DB 1) with a 10-min TTL, so the user can be on the verify page before the email even lands — exactly the right UX.

> This mirrors the `QUEUE_CONNECTION=redis` recommendation already tracked in [REDIS_USAGE_ANALYSIS.md §2](./REDIS_USAGE_ANALYSIS.md).

---

## 4. 🟡 #3 — The login-success event only fires for admin

### Evidence
Only [app/Http/Controllers/Auth/LoginController.php:57](../app/Http/Controllers/Auth/LoginController.php#L57) dispatches `UserLoginSuccess`. The Student / Trainer / Center controllers call `Auth::guard(...)->attempt()` and never fire it — so `last_login`, `last_ip`, and `login_count` are **never recorded for those three guards**.

This isn't a speed bug, but it means whatever you do in #1 must be applied consistently. Two options:

- **Hook Laravel's built-in `Login` event** (`Illuminate\Auth\Events\Login`) instead of the custom one — it fires for *every* guard automatically. Listen for it and update stats there; then you can delete the manual `event(new UserLoginSuccess(...))` line and the per-guard gap closes itself.
- Or dispatch `UserLoginSuccess` from each of the four controllers (more duplication — see #8).

**Recommended:** listen on the framework `Login` event; it's the single hot-path hook that already covers all four guards.

---

## 5. 🟡 #4 — `UserLoginSuccess` carries the whole request

### Evidence
```php
// app/Events/Auth/UserLoginSuccess.php:30
$data = $request->except(['password', 'password_confirmation']);  // everything else kept
$data['last_ip'] = optional(request())->getClientIp();
$this->request = $data;     // serialized with the event (SerializesModels)
```
Only `last_ip` is ever read by the listener, yet the event hauls the entire input array. Once the listener is queued (#1), this whole blob gets **serialized into Redis** on every login for no reason. Pass only what's used:
```php
public function __construct(Request $request, User $user)
{
    $this->user   = $user;
    $this->lastIp = $request->getClientIp();   // a string, not the request bag
}
```
Smaller payload, faster serialize/unserialize, and no risk of accidentally persisting sensitive fields.

---

## 6. 🟡 #5 — Collapse the per-login settings lookups

### Evidence
Each password login calls `LoginMethods::passwordEnabled()` (1 lookup) plus `redirectIfPasswordLoginDisabled()` on the GET (more). Every `LoginMethods::enabled()` →
```php
Setting::get($key)
  → Setting::has($key)            // getAllSettings()->whereStrict(...)->count()
  → getAllSettings()->where('name',$key)->first()   // a SECOND full-collection scan
```
`getAllSettings()` is `Cache::rememberForever('settings.all', ...)` ([Setting.php:154](../Modules/Settings/Models/Setting.php#L154)) so there's **no extra DB hit** — good. But each `get()` walks the whole settings collection **twice** (once in `has`, once in `get`). With a handful of settings this is negligible; it only matters if `settings.all` grows large. Two cheap improvements:

- **Key the cache by name once:** cache `settings.all` as a `keyBy('name')` map so `has`/`get` become O(1) hash lookups instead of O(n) scans:
  ```php
  return Cache::rememberForever('settings.all', fn () => self::all()->keyBy('name'));
  // then: $all->has($key) / $all->get($key)  — no ->where()->first()
  ```
- **Avoid the double scan:** in `get()`, look the setting up **once** and reuse it instead of calling `has()` then scanning again.

This is a micro-optimization — do it only if the settings table is large or you profile it hot. The bigger wins are #1 and #2.

---

## 7. 🟢 #6 / #7 — Smaller tuning items

- **`save()` → targeted update** (#6): covered by Fix B in §2. Avoids firing model observers and bumping `updated_at` on every login.
- **bcrypt cost** (#7): `Auth::attempt` runs bcrypt to verify the password — intentionally the slowest single step (~50–150 ms by design). **Do not lower it for speed at the expense of security.** Do confirm the cost matches the host: a default cost of 12 on a modest box can be 200 ms+. Pin it explicitly in `config/hashing.php` (`'rounds' => 12`) and benchmark; 10–12 is the sane range. If the server has a modern CPU and you want both speed and strength, consider Argon2id (`'driver' => 'argon2id'`). The point is to *choose* the cost deliberately, not to chase it down.

---

## 8. 🔵 #8 — Four duplicated controllers (maintainability, not speed)

The Admin / Student / Trainer / Center `LoginController`s are ~95% identical — same `store()`, same `ensureIsNotRateLimited()`, same throttle logic. The only real differences are `$guard`, the model class, the `throttleKey` prefix, and the view name.

Extract the shared password-login flow into a trait (sibling to `HandlesOtpLogin`, e.g. `HandlesPasswordLogin`) or a base controller, parameterised by `$guard` and an abstract `findUserByEmail()`. This doesn't speed up a request, but it means a fix like #1/#3 is written **once** instead of four times — which is exactly the trap #3 fell into.

---

## 9. Recommended Order of Work

1. **`QUEUE_CONNECTION=redis` + run a worker** — unblocks #1 and #2 in one move. (§2, §3)
2. **Queue `UpdateLoginData`** and switch its body to a targeted `DB::table()->update()`. (§2)
3. **Queue the OTP mailable** (`->queue()` + `ShouldQueue`). (§3)
4. **Move stats to the framework `Login` event** so all four guards record logins. (§4)
5. **Trim `UserLoginSuccess`** to carry only `last_ip`. (§5)
6. *(optional)* `keyBy('name')` the settings cache + de-dup the `has`/`get` scan. (§6)
7. *(optional)* Pin and benchmark the bcrypt cost. (§7)
8. *(optional)* De-duplicate the four controllers into a shared trait/base. (§8)

### Expected effect
Steps 1–3 remove the two synchronous I/O operations (DB write + SMTP) from the login response path entirely — the user gets their redirect as soon as `Auth::attempt` + session regen finish. That's the dominant latency win; everything after is cleanup and correctness.

---

## 10. What's *already_ fast (don't touch)

- **Sessions, cache, OTP storage, rate limiting** all run on Redis — verified in [REDIS_USAGE_ANALYSIS.md](./REDIS_USAGE_ANALYSIS.md). Login throttling is atomic `INCR`+TTL on Redis: correct and cheap.
- **`PanelRedirector`** is pure in-memory logic (array config + one `session()->pull`) — no I/O. Leave it.
- **`settings.all` cache** already prevents a DB hit per settings read.
- **`status => 1` in the credentials array** correctly lets the DB reject blocked users inside the single `Auth::attempt` query — no extra round-trip.

---

*Generated from a code-level audit of the sign-in path. File references are clickable and point at the exact lines analyzed. Pairs with [REDIS_USAGE_ANALYSIS.md](./REDIS_USAGE_ANALYSIS.md) — the queue-driver switch in §2/§3 here is the same change tracked as that doc's P0.*
