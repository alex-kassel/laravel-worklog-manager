<?php

namespace AlexKassel\LaravelWorklogManager\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \AlexKassel\LaravelWorklogManager\DTOs\WorklogContext startSession(string $userId, string $scope, ?string $boundary = null, string $clientSlug = 'default', array $metadata = [])
 * @method static \AlexKassel\LaravelWorklogManager\DTOs\WorklogContext pauseSession(string $userId, ?string $reason = null, string $clientSlug = 'default')
 * @method static \AlexKassel\LaravelWorklogManager\DTOs\WorklogContext resumeSession(string $userId, string $clientSlug = 'default')
 * @method static \AlexKassel\LaravelWorklogManager\DTOs\WorklogContext closeSession(string $userId, string $outcome, ?string $nextAction = null, string $clientSlug = 'default', array $metrics = [])
 */
class WorklogManager extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'worklog.manager';
    }
}
