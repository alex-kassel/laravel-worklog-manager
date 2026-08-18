<?php

namespace AlexKassel\LaravelWorklogManager\Commands;

use Illuminate\Console\Command;
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;

class WorklogStartCommand extends Command
{
    protected $signature = 'worklog:start
                            {--user= : Operator or user ID}
                            {--scope= : Subproject scope (e.g. scraper-core)}
                            {--boundary= : Decision boundary / focus summary}
                            {--tenant=default : Tenant client slug}
                            {--json : Output result in JSON format}';

    protected $description = 'Start a tracked worklog session';

    public function handle(): int
    {
        $user = $this->option('user') ?: 'cli-user';
        $scope = $this->option('scope') ?: 'global';
        $boundary = $this->option('boundary');
        $tenant = $this->option('tenant') ?: 'default';

        $context = WorklogManager::startSession(
            userId: $user,
            scope: $scope,
            boundary: $boundary,
            clientSlug: $tenant
        );

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => 'success',
                'session_id' => $context->sessionId,
                'user_id' => $context->userId,
                'scope' => $context->scope,
                'boundary' => $context->boundary,
            ]));
            return 0;
        }

        $this->info("Started worklog session [{$context->sessionId}] for user [{$context->userId}] in scope [{$context->scope}].");
        return 0;
    }
}
