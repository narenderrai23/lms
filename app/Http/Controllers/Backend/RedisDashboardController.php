<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class RedisDashboardController extends Controller
{
    /**
     * Logical Redis connections (config/database.php → 'redis') surfaced on the
     * dashboard, with a human label and the role each one plays in the app.
     */
    private const CONNECTIONS = [
        'default'  => ['label' => 'Default', 'role' => 'App / Queue / Locks'],
        'cache'    => ['label' => 'Cache', 'role' => 'Application cache, rate limiting, OTP'],
        'sessions' => ['label' => 'Sessions', 'role' => 'User session store'],
    ];

    /**
     * Show the Redis management dashboard: server health, per-connection key
     * counts, and maintenance actions. Degrades gracefully when Redis is down.
     */
    public function index(): View
    {
        $info = null;
        $error = null;

        try {
            // INFO is read from the primary connection; all logical connections
            // here point at the same server, only the logical DB index differs.
            $info = Redis::connection('default')->info();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $server = $info ? $this->summariseServer($info) : null;
        $connections = $this->connectionStats();

        return view('backend.redis.index', [
            'server'        => $server,
            'connections'   => $connections,
            'error'         => $error,
            'redisClient'   => config('database.redis.client'),
            'module_title'  => 'Redis Dashboard',
            'module_name'   => 'redis',
            'module_icon'   => 'ti ti-database',
            'module_action' => 'Manage',
        ]);
    }

    /**
     * Measure round-trip latency to Redis with a PING and report it back.
     */
    public function ping(): RedirectResponse
    {
        try {
            $start = microtime(true);
            Redis::connection('default')->ping();
            $ms = round((microtime(true) - $start) * 1000, 2);

            flash("Redis responded in {$ms} ms.")->success()->important();
        } catch (\Throwable $e) {
            flash('Redis ping failed: '.$e->getMessage())->error()->important();
        }

        logUserAccess('Redis Dashboard | Ping');

        return back();
    }

    /**
     * Flush the application cache store only (the cache Redis database). Sessions
     * and queue data live on other databases and are left untouched.
     */
    public function flushCache(): RedirectResponse
    {
        try {
            Cache::store('redis')->flush();
            flash('Application cache flushed.')->success()->important();
        } catch (\Throwable $e) {
            flash('Failed to flush cache: '.$e->getMessage())->error()->important();
        }

        logUserAccess('Redis Dashboard | Flush Cache');

        return back();
    }

    /**
     * Flush the session database only. This signs every user out (their session
     * keys are removed) but never touches cache or queue data.
     */
    public function flushSessions(): RedirectResponse
    {
        try {
            Redis::connection('sessions')->flushdb();
            flash('All sessions cleared. Users will need to sign in again.')->success()->important();
        } catch (\Throwable $e) {
            flash('Failed to clear sessions: '.$e->getMessage())->error()->important();
        }

        logUserAccess('Redis Dashboard | Flush Sessions');

        return back();
    }

    /**
     * Per-connection live stats: configured DB index and current key count.
     *
     * @return array<int, array<string, mixed>>
     */
    private function connectionStats(): array
    {
        $rows = [];

        foreach (self::CONNECTIONS as $name => $meta) {
            $row = [
                'name'      => $name,
                'label'     => $meta['label'],
                'role'      => $meta['role'],
                'database'  => config("database.redis.{$name}.database"),
                'keys'      => null,
                'reachable' => false,
            ];

            try {
                $row['keys'] = Redis::connection($name)->dbsize();
                $row['reachable'] = true;
            } catch (\Throwable $e) {
                // Leave keys null / reachable false; the view shows a dash.
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Reduce the raw INFO payload to the handful of metrics worth showing.
     *
     * @param  array<string, mixed>  $info
     * @return array<string, mixed>
     */
    private function summariseServer(array $info): array
    {
        // Predis returns a flat associative array; phpredis nests by section.
        // Flatten so a single key lookup works for either client.
        $flat = [];
        foreach ($info as $key => $value) {
            if (is_array($value)) {
                $flat += $value;
            } else {
                $flat[$key] = $value;
            }
        }

        $hits = (int) ($flat['keyspace_hits'] ?? 0);
        $misses = (int) ($flat['keyspace_misses'] ?? 0);
        $total = $hits + $misses;
        $hitRate = $total > 0 ? round($hits / $total * 100, 1) : null;

        $uptimeSeconds = (int) ($flat['uptime_in_seconds'] ?? 0);

        return [
            'version'          => $flat['redis_version'] ?? 'unknown',
            'mode'             => $flat['redis_mode'] ?? 'standalone',
            'uptime'           => $this->humanUptime($uptimeSeconds),
            'connected_clients' => (int) ($flat['connected_clients'] ?? 0),
            'used_memory_human' => $flat['used_memory_human'] ?? '—',
            'used_memory_peak_human' => $flat['used_memory_peak_human'] ?? '—',
            'ops_per_sec'      => (int) ($flat['instantaneous_ops_per_sec'] ?? 0),
            'total_commands'   => (int) ($flat['total_commands_processed'] ?? 0),
            'hits'             => $hits,
            'misses'           => $misses,
            'hit_rate'         => $hitRate,
            'evicted_keys'     => (int) ($flat['evicted_keys'] ?? 0),
            'maxmemory_policy' => $flat['maxmemory_policy'] ?? '—',
        ];
    }

    /**
     * Format an uptime in seconds as a short "Nd Nh Nm" string.
     */
    private function humanUptime(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        $parts[] = "{$minutes}m";

        return implode(' ', $parts);
    }
}
