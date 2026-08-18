<?php

namespace AlexKassel\LaravelWorklogManager;

use DateTimeImmutable;
use Illuminate\Contracts\Container\Container;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogManagerInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;
use AlexKassel\LaravelWorklogManager\Engines\WorklogTimeEngine;
use AlexKassel\LaravelWorklogManager\Exceptions\SessionAlreadyClosedException;
use AlexKassel\LaravelWorklogManager\Exceptions\SessionNotPausedException;
use AlexKassel\LaravelWorklogManager\Pipelines\WorklogPipeline;

class WorklogManager implements WorklogManagerInterface
{
    /**
     * In-memory session stacks indexed by "{$userId}:{$clientSlug}".
     *
     * @var array<string, WorklogContext>
     */
    protected array $activeSessions = [];

    /**
     * Global session index counter.
     */
    protected static int $sessionCounter = 1;

    public function __construct(
        protected Container $container,
        protected WorklogTimeEngine $timeEngine,
        protected WorklogPipeline $pipeline
    ) {}

    public function startSession(
        string $userId,
        string $scope,
        ?string $boundary = null,
        string $clientSlug = 'default',
        array $metadata = []
    ): WorklogContext {
        $key = "{$userId}:{$clientSlug}";
        $sessionId = sprintf('S-%03d', self::$sessionCounter++);

        $context = new WorklogContext(
            sessionId: $sessionId,
            userId: $userId,
            clientSlug: $clientSlug,
            scope: $scope,
            status: 'ACTIVE',
            boundary: $boundary,
            startedAt: new DateTimeImmutable('now'),
            metadata: $metadata
        );

        $this->activeSessions[$key] = $context;

        return $this->runPipeline($context);
    }

    public function pauseSession(
        string $userId,
        ?string $reason = null,
        string $clientSlug = 'default'
    ): WorklogContext {
        $key = "{$userId}:{$clientSlug}";
        $context = $this->getActiveSession($key);

        if ($context->status === 'CLOSED') {
            throw new SessionAlreadyClosedException($context->sessionId);
        }

        $pauses = $context->pauses;
        $pauses[] = [
            'paused_at' => new DateTimeImmutable('now'),
            'resumed_at' => null,
            'reason' => $reason,
            'duration_seconds' => 0,
        ];

        $updated = $context->with([
            'status' => 'PAUSED',
            'pauses' => $pauses,
        ]);

        $this->activeSessions[$key] = $updated;

        return $this->runPipeline($updated);
    }

    public function resumeSession(
        string $userId,
        string $clientSlug = 'default'
    ): WorklogContext {
        $key = "{$userId}:{$clientSlug}";
        $context = $this->getActiveSession($key);

        if ($context->status !== 'PAUSED') {
            throw new SessionNotPausedException($context->sessionId);
        }

        $pauses = $context->pauses;
        $lastIdx = count($pauses) - 1;

        if ($lastIdx >= 0 && $pauses[$lastIdx]['resumed_at'] === null) {
            $now = new DateTimeImmutable('now');
            $pauses[$lastIdx]['resumed_at'] = $now;
            $pauses[$lastIdx]['duration_seconds'] = max(0, $now->getTimestamp() - $pauses[$lastIdx]['paused_at']->getTimestamp());
        }

        $updated = $context->with([
            'status' => 'ACTIVE',
            'pauses' => $pauses,
        ]);

        $this->activeSessions[$key] = $updated;

        return $this->runPipeline($updated);
    }

    public function closeSession(
        string $userId,
        string $outcome,
        ?string $nextAction = null,
        string $clientSlug = 'default',
        array $metrics = []
    ): WorklogContext {
        $key = "{$userId}:{$clientSlug}";
        $context = $this->getActiveSession($key);

        if ($context->status === 'CLOSED') {
            throw new SessionAlreadyClosedException($context->sessionId);
        }

        $now = new DateTimeImmutable('now');
        $pauses = $context->pauses;

        // If currently paused, close the active pause
        if ($context->status === 'PAUSED' && !empty($pauses)) {
            $lastIdx = count($pauses) - 1;
            if ($pauses[$lastIdx]['resumed_at'] === null) {
                $pauses[$lastIdx]['resumed_at'] = $now;
                $pauses[$lastIdx]['duration_seconds'] = max(0, $now->getTimestamp() - $pauses[$lastIdx]['paused_at']->getTimestamp());
            }
        }

        $wallSeconds = $this->timeEngine->calculateWallClockSeconds($context->startedAt, $now);
        $pauseSeconds = $this->timeEngine->calculateTotalPauseSeconds($pauses, $now);
        $activeSeconds = $this->timeEngine->calculateActiveSeconds($wallSeconds, $pauseSeconds);

        $closedContext = $context->with([
            'status' => 'CLOSED',
            'closedAt' => $now,
            'pauses' => $pauses,
            'wallClockSeconds' => $wallSeconds,
            'pauseSeconds' => $pauseSeconds,
            'activeSeconds' => $activeSeconds,
            'outcome' => $outcome,
            'nextAction' => $nextAction,
            'metrics' => array_merge($context->metrics, $metrics),
        ]);

        unset($this->activeSessions[$key]);

        return $this->runPipeline($closedContext);
    }

    protected function getActiveSession(string $key): WorklogContext
    {
        if (!isset($this->activeSessions[$key])) {
            // Auto-provision default active session if signal received without explicit startSession
            $parts = explode(':', $key);
            $userId = $parts[0] ?? 'system';
            $clientSlug = $parts[1] ?? 'default';

            $this->activeSessions[$key] = new WorklogContext(
                sessionId: sprintf('S-%03d', self::$sessionCounter++),
                userId: $userId,
                clientSlug: $clientSlug,
                scope: 'global',
                status: 'ACTIVE',
                boundary: 'Auto-provisioned session',
                startedAt: new DateTimeImmutable('now')
            );
        }

        return $this->activeSessions[$key];
    }

    protected function runPipeline(WorklogContext $context): WorklogContext
    {
        $processors = config('worklog-manager.pipeline', [
            Processors\MarkdownWorklogProcessor::class,
            Processors\DatabaseWorklogProcessor::class,
            Processors\EventDispatcherProcessor::class,
        ]);

        return $this->pipeline->sendThrough($processors)->process($context);
    }
}
