<?php

namespace AlexKassel\LaravelWorklogManager\Engines;

use DateTimeImmutable;
use DateTimeZone;

class WorklogTimeEngine
{
    /**
     * Merge raw pause intervals into a list of non-overlapping intervals and calculate total pause seconds.
     *
     * @param array<int, array{paused_at: DateTimeImmutable, resumed_at: ?DateTimeImmutable, reason: ?string, duration_seconds: int}> $pauses
     * @param DateTimeImmutable|null $now Reference timestamp for open pause intervals
     * @return int Merged total pause seconds
     */
    public function calculateTotalPauseSeconds(array $pauses, ?DateTimeImmutable $now = null): int
    {
        if (empty($pauses)) {
            return 0;
        }

        $now = $now ?? new DateTimeImmutable('now');

        // Convert intervals to timestamps
        $intervals = [];
        foreach ($pauses as $pause) {
            $start = $pause['paused_at']->getTimestamp();
            $end = $pause['resumed_at'] ? $pause['resumed_at']->getTimestamp() : $now->getTimestamp();
            if ($end > $start) {
                $intervals[] = ['start' => $start, 'end' => $end];
            }
        }

        if (empty($intervals)) {
            return 0;
        }

        // Sort intervals by start time
        usort($intervals, fn ($a, $b) => $a['start'] <=> $b['start']);

        // Merge overlapping intervals
        $merged = [$intervals[0]];
        for ($i = 1; $i < count($intervals); $i++) {
            $lastIndex = count($merged) - 1;
            if ($intervals[$i]['start'] <= $merged[$lastIndex]['end']) {
                $merged[$lastIndex]['end'] = max($merged[$lastIndex]['end'], $intervals[$i]['end']);
            } else {
                $merged[] = $intervals[$i];
            }
        }

        // Sum merged durations
        $totalSeconds = 0;
        foreach ($merged as $interval) {
            $totalSeconds += ($interval['end'] - $interval['start']);
        }

        return $totalSeconds;
    }

    /**
     * Calculate wall-clock duration in seconds.
     *
     * @param DateTimeImmutable $startedAt
     * @param DateTimeImmutable|null $closedAt
     * @return int
     */
    public function calculateWallClockSeconds(DateTimeImmutable $startedAt, ?DateTimeImmutable $closedAt = null): int
    {
        $closedAt = $closedAt ?? new DateTimeImmutable('now');
        return max(0, $closedAt->getTimestamp() - $startedAt->getTimestamp());
    }

    /**
     * Calculate net active duration in seconds (WallClock - PauseSeconds).
     *
     * @param int $wallClockSeconds
     * @param int $pauseSeconds
     * @return int Net active seconds (guaranteed >= 0)
     */
    public function calculateActiveSeconds(int $wallClockSeconds, int $pauseSeconds): int
    {
        return max(0, $wallClockSeconds - $pauseSeconds);
    }

    /**
     * Format a DateTimeImmutable into an RFC 3339 timestamp with configured timezone.
     *
     * @param DateTimeImmutable $dateTime
     * @param string $timezone
     * @return string e.g. 2026-08-18T21:10:00+02:00
     */
    public function formatRfc3339(DateTimeImmutable $dateTime, string $timezone = 'Europe/Berlin'): string
    {
        $targetTz = new DateTimeZone($timezone);
        return $dateTime->setTimezone($targetTz)->format(DATE_RFC3339);
    }

    /**
     * Format seconds into human-readable HH:MM:SS string.
     *
     * @param int $seconds
     * @return string e.g. 01:30:00
     */
    public function formatHms(int $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    /**
     * Format seconds into ISO 8601 duration string.
     *
     * @param int $seconds
     * @return string e.g. PT1H30M0S
     */
    public function formatIso8601Duration(int $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        $parts = 'PT';
        if ($hours > 0) {
            $parts .= "{$hours}H";
        }
        if ($minutes > 0 || $hours > 0) {
            $parts .= "{$minutes}M";
        }
        $parts .= "{$secs}S";

        return $parts;
    }
}
