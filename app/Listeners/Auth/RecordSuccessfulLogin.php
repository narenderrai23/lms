<?php

namespace App\Listeners\Auth;

use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Records login stats (last_login, last_ip, login_count) for every guard.
 *
 * Hooks the framework Login event rather than a custom one, so it fires
 * automatically for all four guards (web/admin, student, trainer, center)
 * and for both password and OTP sign-in. This also closes the prior gap
 * where only admin password logins were ever audited.
 *
 * Intentionally synchronous: the write is a single indexed UPDATE
 * (~1ms, negligible next to bcrypt's ~100ms verify) and we want the
 * audit record to be reliable rather than dependent on a queue worker
 * being up. It skips model events and the updated_at touch on purpose.
 */
class RecordSuccessfulLogin
{
    /** Per-request cache of which guard tables have a login_count column. */
    protected static array $hasLoginCount = [];

    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof Model || ! $user->getKey()) {
            return;
        }

        $table = $user->getTable();
        $ip = request()?->ip() ?? '0.0.0.0';

        $values = [
            'last_login' => now(),
            'last_ip'    => $ip,
        ];

        // login_count exists on the users table but not on the
        // student/trainer/center tables — only bump it where present.
        if ($this->tableHasLoginCount($table)) {
            $values['login_count'] = DB::raw('login_count + 1');
        }

        DB::table($table)
            ->where($user->getKeyName(), $user->getKey())
            ->update($values);

        Log::info(sprintf(
            'Login success | guard:%s | table:%s | id:%s | ip:%s',
            $event->guard,
            $table,
            $user->getKey(),
            $ip
        ));
    }

    protected function tableHasLoginCount(string $table): bool
    {
        return static::$hasLoginCount[$table] ??= Schema::hasColumn($table, 'login_count');
    }
}
