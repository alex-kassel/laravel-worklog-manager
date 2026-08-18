<?php

namespace AlexKassel\LaravelWorklogManager\DTOs;

use DateTimeImmutable;

readonly class WorklogContext
{
    /**
     * @param string $sessionId Unique session identifier (e.g. S-001)
     * @param string $userId Operator or user identifier
     * @param string $clientSlug Tenant or client partitioning key
     * @param string $scope Subproject scope (e.g. scraper-core)
     * @param string $status Session status (ACTIVE, PAUSED, CLOSED)
     * @param string|null $boundary Focus / decision boundary summary
     * @param DateTimeImmutable $startedAt Session initialization timestamp
     * @param DateTimeImmutable|null $closedAt Session closure timestamp
     * @param array<int, array{paused_at: DateTimeImmutable, resumed_at: ?DateTimeImmutable, reason: ?string, duration_seconds: int}> $pauses
     * @param int $wallClockSeconds Total elapsed wall-clock seconds
     * @param int $pauseSeconds Merged total pause seconds
     * @param int $activeSeconds Net active duration seconds
     * @param string|null $outcome Outcome summary upon closing
     * @param string|null $nextAction Next action instruction
     * @param array<string, mixed> $metrics Execution metrics
     * @param array<string, mixed> $metadata Arbitrary contextual metadata
     */
    public function __construct(
        public string $sessionId,
        public string $userId,
        public string $clientSlug,
        public string $scope,
        public string $status,
        public ?string $boundary,
        public DateTimeImmutable $startedAt,
        public ?DateTimeImmutable $closedAt = null,
        public array $pauses = [],
        public int $wallClockSeconds = 0,
        public int $pauseSeconds = 0,
        public int $activeSeconds = 0,
        public ?string $outcome = null,
        public ?string $nextAction = null,
        public array $metrics = [],
        public array $metadata = []
    ) {}

    /**
     * Return a mutated copy with updated parameters.
     *
     * @param array<string, mixed> $changes
     * @return self
     */
    public function with(array $changes): self
    {
        return new self(
            sessionId: $changes['sessionId'] ?? $this->sessionId,
            userId: $changes['userId'] ?? $this->userId,
            clientSlug: $changes['clientSlug'] ?? $this->clientSlug,
            scope: $changes['scope'] ?? $this->scope,
            status: $changes['status'] ?? $this->status,
            boundary: array_key_exists('boundary', $changes) ? $changes['boundary'] : $this->boundary,
            startedAt: $changes['startedAt'] ?? $this->startedAt,
            closedAt: array_key_exists('closedAt', $changes) ? $changes['closedAt'] : $this->closedAt,
            pauses: $changes['pauses'] ?? $this->pauses,
            wallClockSeconds: $changes['wallClockSeconds'] ?? $this->wallClockSeconds,
            pauseSeconds: $changes['pauseSeconds'] ?? $this->pauseSeconds,
            activeSeconds: $changes['activeSeconds'] ?? $this->activeSeconds,
            outcome: array_key_exists('outcome', $changes) ? $changes['outcome'] : $this->outcome,
            nextAction: array_key_exists('nextAction', $changes) ? $changes['nextAction'] : $this->nextAction,
            metrics: $changes['metrics'] ?? $this->metrics,
            metadata: $changes['metadata'] ?? $this->metadata
        );
    }
}
