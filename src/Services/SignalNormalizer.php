<?php

namespace AlexKassel\LaravelWorklogManager\Services;

use DateTimeImmutable;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class SignalNormalizer
{
    /**
     * Normalize raw array payload into a WorklogContext DTO.
     *
     * @param array<string, mixed> $payload
     * @return WorklogContext
     */
    public function normalize(array $payload): WorklogContext
    {
        $startedAt = isset($payload['started_at']) && $payload['started_at'] instanceof DateTimeImmutable
            ? $payload['started_at']
            : new DateTimeImmutable($payload['started_at'] ?? 'now');

        $closedAt = null;
        if (isset($payload['closed_at'])) {
            $closedAt = $payload['closed_at'] instanceof DateTimeImmutable
                ? $payload['closed_at']
                : new DateTimeImmutable($payload['closed_at']);
        }

        return new WorklogContext(
            sessionId: (string) ($payload['session_id'] ?? $payload['sessionId'] ?? 'S-000'),
            userId: (string) ($payload['user_id'] ?? $payload['userId'] ?? 'system'),
            clientSlug: (string) ($payload['client_slug'] ?? $payload['clientSlug'] ?? 'default'),
            scope: (string) ($payload['scope'] ?? 'global'),
            status: (string) ($payload['status'] ?? 'ACTIVE'),
            boundary: isset($payload['boundary']) ? (string) $payload['boundary'] : null,
            startedAt: $startedAt,
            closedAt: $closedAt,
            pauses: (array) ($payload['pauses'] ?? []),
            wallClockSeconds: (int) ($payload['wall_clock_seconds'] ?? $payload['wallClockSeconds'] ?? 0),
            pauseSeconds: (int) ($payload['pause_seconds'] ?? $payload['pauseSeconds'] ?? 0),
            activeSeconds: (int) ($payload['active_seconds'] ?? $payload['activeSeconds'] ?? 0),
            outcome: isset($payload['outcome']) ? (string) $payload['outcome'] : null,
            nextAction: isset($payload['next_action']) ? (string) $payload['next_action'] : (isset($payload['nextAction']) ? (string) $payload['nextAction'] : null),
            metrics: (array) ($payload['metrics'] ?? []),
            metadata: (array) ($payload['metadata'] ?? [])
        );
    }
}
