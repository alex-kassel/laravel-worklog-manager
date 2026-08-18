<?php

namespace AlexKassel\LaravelWorklogManager\Contracts;

use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

interface WorklogManagerInterface
{
    /**
     * Start a new worklog session.
     *
     * @param string $userId Operator / user identifier
     * @param string $scope Subproject scope
     * @param string|null $boundary Focus / decision boundary summary
     * @param string $clientSlug Tenant partitioning key
     * @param array<string, mixed> $metadata Additional context metadata
     * @return WorklogContext
     */
    public function startSession(
        string $userId,
        string $scope,
        ?string $boundary = null,
        string $clientSlug = 'default',
        array $metadata = []
    ): WorklogContext;

    /**
     * Pause an active worklog session.
     *
     * @param string $userId
     * @param string|null $reason
     * @param string $clientSlug
     * @return WorklogContext
     */
    public function pauseSession(
        string $userId,
        ?string $reason = null,
        string $clientSlug = 'default'
    ): WorklogContext;

    /**
     * Resume a paused worklog session.
     *
     * @param string $userId
     * @param string $clientSlug
     * @return WorklogContext
     */
    public function resumeSession(
        string $userId,
        string $clientSlug = 'default'
    ): WorklogContext;

    /**
     * Close an active or paused worklog session.
     *
     * @param string $userId
     * @param string $outcome
     * @param string|null $nextAction
     * @param string $clientSlug
     * @param array<string, mixed> $metrics
     * @return WorklogContext
     */
    public function closeSession(
        string $userId,
        string $outcome,
        ?string $nextAction = null,
        string $clientSlug = 'default',
        array $metrics = []
    ): WorklogContext;
}
