<?php

namespace AlexKassel\LaravelWorklogManager\Commands;

use Illuminate\Console\Command;
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;

class WorklogResumeCommand extends Command
{
    protected $signature = 'worklog:resume
                            {--user= : Operator or user ID}
                            {--tenant=default : Tenant client slug}
                            {--json : Output result in JSON format}';

    protected $description = 'Resume a paused worklog session';

    public function handle(): int
    {
        $user = $this->option('user') ?: 'cli-user';
        $tenant = $this->option('tenant') ?: 'default';

        $context = WorklogManager::resumeSession(
            userId: $user,
            clientSlug: $tenant
        );

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => 'resumed',
                'session_id' => $context->sessionId,
                'user_id' => $context->userId,
            ]));
            return 0;
        }

        $this->info("Resumed worklog session [{$context->sessionId}] for user [{$context->userId}].");
        return 0;
    }
}
