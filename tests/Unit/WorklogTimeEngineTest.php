<?php

namespace AlexKassel\LaravelWorklogManager\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use AlexKassel\LaravelWorklogManager\Engines\WorklogTimeEngine;

class WorklogTimeEngineTest extends TestCase
{
    protected WorklogTimeEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new WorklogTimeEngine();
    }

    public function test_active_duration_calculates_correctly_with_single_pause(): void
    {
        $start = new DateTimeImmutable('2026-08-18 10:00:00');
        $close = new DateTimeImmutable('2026-08-18 12:00:00'); // 7200 seconds wall clock

        $pauses = [
            [
                'paused_at' => new DateTimeImmutable('2026-08-18 10:30:00'),
                'resumed_at' => new DateTimeImmutable('2026-08-18 11:00:00'), // 1800 seconds pause
                'reason' => 'Lunch break',
                'duration_seconds' => 1800,
            ],
        ];

        $wallSeconds = $this->engine->calculateWallClockSeconds($start, $close);
        $pauseSeconds = $this->engine->calculateTotalPauseSeconds($pauses);
        $activeSeconds = $this->engine->calculateActiveSeconds($wallSeconds, $pauseSeconds);

        $this->assertEquals(7200, $wallSeconds);
        $this->assertEquals(1800, $pauseSeconds);
        $this->assertEquals(5400, $activeSeconds); // 01:30:00 net duration
        $this->assertEquals('01:30:00', $this->engine->formatHms($activeSeconds));
        $this->assertEquals('PT1H30M0S', $this->engine->formatIso8601Duration($activeSeconds));
    }

    public function test_overlapping_pause_intervals_are_merged_deterministically(): void
    {
        $pauses = [
            [
                'paused_at' => new DateTimeImmutable('2026-08-18 10:00:00'),
                'resumed_at' => new DateTimeImmutable('2026-08-18 10:30:00'), // 30 mins
                'reason' => 'Pause 1',
                'duration_seconds' => 1800,
            ],
            [
                'paused_at' => new DateTimeImmutable('2026-08-18 10:15:00'), // Overlaps with Pause 1
                'resumed_at' => new DateTimeImmutable('2026-08-18 11:00:00'), // Extends pause to 60 mins
                'reason' => 'Pause 2',
                'duration_seconds' => 2700,
            ],
        ];

        $totalPause = $this->engine->calculateTotalPauseSeconds($pauses);
        $this->assertEquals(3600, $totalPause); // 60 minutes merged total pause
    }

    public function test_active_duration_never_returns_negative_seconds(): void
    {
        $wallSeconds = 1000;
        $pauseSeconds = 2000;

        $activeSeconds = $this->engine->calculateActiveSeconds($wallSeconds, $pauseSeconds);
        $this->assertEquals(0, $activeSeconds);
    }

    public function test_rfc3339_timestamp_includes_explicit_timezone_offset(): void
    {
        $dt = new DateTimeImmutable('2026-08-18 12:00:00+02:00');
        $formatted = $this->engine->formatRfc3339($dt, 'Europe/Berlin');

        $this->assertStringContainsString('+02:00', $formatted);
    }
}
