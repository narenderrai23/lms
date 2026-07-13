<?php

namespace Tests\Unit;

use Illuminate\Support\Carbon;
use Modules\Course\Services\WatchAggregator;
use Tests\TestCase;

/**
 * Pure-logic tests for the watch-state maths — the shared core of the hot
 * (Redis) and durable (job) paths. No DB or Redis; boots the app only so
 * config('app.timezone') resolves.
 */
class WatchAggregatorTest extends TestCase
{
    private int $now;

    protected function setUp(): void
    {
        parent::setUp();
        // A fixed instant so timestamp assertions are deterministic.
        $this->now = Carbon::create(2026, 7, 13, 12, 0, 0, 'UTC')->getTimestamp();
    }

    private function base(): array
    {
        return ['enrollment_id' => 1, 'content_id' => 2, 'sessions' => []];
    }

    public function test_accumulates_watch_time_and_merges_unique_coverage(): void
    {
        $s = WatchAggregator::apply($this->base(), [
            'duration' => 100, 'spent' => 30, 'segments' => [[0, 30]],
        ], $this->now);
        $s = WatchAggregator::apply($s, [
            'duration' => 100, 'spent' => 40, 'segments' => [[20, 60]], // overlaps 20-30
        ], $this->now);

        $this->assertSame(60, $s['watched_seconds']);      // union 0-60
        $this->assertSame(70, $s['total_watch_seconds']);  // 30 + 40 (replays count)
        $this->assertSame(60, $s['watch_percent']);
    }

    public function test_scrubbing_to_the_end_does_not_complete(): void
    {
        $s = WatchAggregator::apply($this->base(), [
            'duration' => 100, 'position' => 100, 'segments' => [[99, 100]],
        ], $this->now);

        $this->assertLessThanOrEqual(2, $s['watch_percent']);
        $this->assertNull($s['completed_at']);
    }

    public function test_reaching_90_percent_marks_complete_once(): void
    {
        $s = WatchAggregator::apply($this->base(), [
            'duration' => 100, 'segments' => [[0, 95]],
        ], $this->now);

        $this->assertSame(95, $s['watch_percent']);
        $this->assertSame($this->now, $s['completed_at']);

        // A later beat must not move completed_at.
        $s2 = WatchAggregator::apply($s, ['duration' => 100, 'segments' => [[95, 100]]], $this->now + 500);
        $this->assertSame($this->now, $s2['completed_at']);
    }

    public function test_new_session_token_increments_play_count_and_stamps_first_played(): void
    {
        $s = WatchAggregator::apply($this->base(), [
            'duration' => 100, 'session' => ['token' => 'a', 'start' => 0, 'end' => 20, 'spent' => 20],
        ], $this->now);
        $this->assertSame(1, $s['play_count']);
        $this->assertSame($this->now, $s['first_played_at']);

        // Same token again → same play (no increment), session updated.
        $s = WatchAggregator::apply($s, [
            'duration' => 100, 'session' => ['token' => 'a', 'start' => 0, 'end' => 50, 'spent' => 50],
        ], $this->now + 10);
        $this->assertSame(1, $s['play_count']);
        $this->assertSame(50, $s['sessions']['a']['end_seconds']);

        // New token → a second play.
        $s = WatchAggregator::apply($s, [
            'duration' => 100, 'session' => ['token' => 'b', 'start' => 40, 'end' => 90, 'spent' => 50],
        ], $this->now + 20);
        $this->assertSame(2, $s['play_count']);
        $this->assertSame($this->now, $s['first_played_at']); // unchanged
        $this->assertSame(40, $s['sessions']['b']['start_percent']);
        $this->assertSame(90, $s['sessions']['b']['end_percent']);
    }

    public function test_percent_recomputes_once_duration_is_known(): void
    {
        $s = WatchAggregator::apply($this->base(), ['duration' => 0, 'segments' => [[0, 40]]], $this->now);
        $this->assertSame(0, $s['watch_percent']);

        $s = WatchAggregator::apply($s, ['duration' => 80, 'segments' => [[40, 80]]], $this->now);
        $this->assertSame(100, $s['watch_percent']);
    }

    public function test_build_view_row_renders_timestamps_in_app_timezone(): void
    {
        config(['app.timezone' => 'Asia/Kolkata']);

        $row = WatchAggregator::buildViewRow(
            $this->base() + ['first_viewed_at' => $this->now, 'last_viewed_at' => $this->now],
            $this->now
        );

        $expected = Carbon::createFromTimestamp($this->now, 'Asia/Kolkata')->toDateTimeString();
        $this->assertSame($expected, $row['first_viewed_at']);
        $this->assertSame($expected, $row['created_at']);
        // Sanity: this must NOT be the UTC rendering (the bug we fixed).
        $this->assertNotSame(Carbon::createFromTimestamp($this->now, 'UTC')->toDateTimeString(), $row['first_viewed_at']);
    }
}
