<?php

namespace Tests\Feature;

use App\Support\DeviceSessions;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

/**
 * Locks in the Redis "Logged In Devices" behaviour, in particular the
 * off-by-one fix: the current browser must always appear in its own list, even
 * before Laravel flushes its session key to Redis at end of request.
 *
 * Requires a reachable Redis server; skipped otherwise, so a machine without
 * one still gets a green run. CI has one (.github/workflows/ci.yml).
 */
class DeviceSessionsTest extends TestCase
{
    protected string $guard = 'student';

    protected int $userId = 777999;

    protected DeviceSessions $devices;

    /** Set once setUp has reached Redis; tearDown must not touch it otherwise. */
    protected bool $redisAvailable = false;

    protected function setUp(): void
    {
        parent::setUp();

        // The feature is redis-only; force it for this test and bail if Redis
        // isn't available rather than fail.
        config()->set('session.driver', 'redis');
        config()->set('session.connection', config('session.connection') ?: 'default');

        try {
            Redis::connection(config('session.connection'))->ping();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Redis not available: '.$e->getMessage());
        }

        $this->redisAvailable = true;

        $this->devices = new DeviceSessions;
        $this->clearIndex();
    }

    protected function tearDown(): void
    {
        // A skipped test still runs tearDown: without Redis, clearing the index
        // here threw "Connection refused" and turned the skip into a failure.
        if ($this->redisAvailable) {
            $this->clearIndex();
        }

        parent::tearDown();
    }

    protected function clearIndex(): void
    {
        $store = Redis::connection(config('session.connection'));
        $prefix = config('database.redis.options.prefix');

        foreach ($store->keys('devices:'.$this->guard.':'.$this->userId) as $full) {
            $key = str_starts_with($full, $prefix) ? substr($full, strlen($prefix)) : $full;
            $store->del($key);
        }
    }

    protected function realSession(?string $id = null): Session
    {
        $session = app('session')->driver();

        if ($id) {
            $session->setId($id);
        }

        $session->start();

        return $session;
    }

    protected function request(Session $session, string $ip, string $ua): Request
    {
        $r = Request::create('/student/devices', 'GET', [], [], [], [
            'REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => $ua,
        ]);
        $r->setLaravelSession($session);

        return $r;
    }

    /** Simulate a login: regenerate (as the controller does) + record + flush. */
    protected function login(string $ip, string $ua): string
    {
        $s = $this->realSession();
        $s->regenerate();
        $this->devices->ensure($this->guard, $this->userId, $this->request($s, $ip, $ua));
        $s->save();

        return $s->getId();
    }

    public function test_single_login_shows_one_device(): void
    {
        $id = $this->login('10.0.0.1', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120');

        $current = $this->realSession($id);
        $list = $this->devices->forUser($this->guard, $this->userId, $this->request($current, '10.0.0.1', 'UA'));

        $this->assertCount(1, $list, 'A single logged-in browser must show exactly one device.');
        $this->assertTrue($list->first()->is_current_device);
    }

    public function test_device_count_matches_number_of_logins_no_off_by_one(): void
    {
        $idA = $this->login('10.0.0.1', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120');
        $idB = $this->login('10.0.0.2', 'Mozilla/5.0 (Macintosh) Safari/17');
        $idC = $this->login('10.0.0.3', 'Mozilla/5.0 (Linux; Android 14) Chrome/120 Mobile');

        // Viewing from the newest browser must list all three.
        $current = $this->realSession($idC);
        $list = $this->devices->forUser($this->guard, $this->userId, $this->request($current, '10.0.0.3', 'UA'));

        $this->assertCount(3, $list, 'Three logins must show three devices (no off-by-one).');
        $this->assertSame($idC, $list->first()->id, 'Current device should sort first.');
        $this->assertTrue($list->firstWhere('id', $idC)->is_current_device);
        $this->assertFalse($list->firstWhere('id', $idA)->is_current_device);
    }

    public function test_current_device_survives_even_if_its_session_key_not_yet_persisted(): void
    {
        $idA = $this->login('10.0.0.1', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120');

        // New browser: record the current device but DO NOT save() the session,
        // mimicking the mid-login request where the key isn't in Redis yet.
        $s = $this->realSession();
        $s->regenerate();
        $newId = $s->getId();
        $req = $this->request($s, '10.0.0.9', 'Mozilla/5.0 (Macintosh) Safari/17');
        $this->devices->ensure($this->guard, $this->userId, $req);
        // intentionally no $s->save()

        $list = $this->devices->forUser($this->guard, $this->userId, $req);

        $this->assertCount(2, $list, 'Current device must show even before its session key is flushed.');
        $this->assertTrue($list->firstWhere('id', $newId)->is_current_device);
    }

    public function test_logout_others_removes_other_devices_only(): void
    {
        $idA = $this->login('10.0.0.1', 'UA-A');
        $idB = $this->login('10.0.0.2', 'UA-B');

        $current = $this->realSession($idA);
        $removed = $this->devices->forgetOthers($this->guard, $this->userId, $this->request($current, '10.0.0.1', 'UA-A'));

        $this->assertSame(1, $removed);

        $list = $this->devices->forUser($this->guard, $this->userId, $this->request($current, '10.0.0.1', 'UA-A'));
        $this->assertCount(1, $list);
        $this->assertSame($idA, $list->first()->id);
    }
}
