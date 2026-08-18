<?php

namespace AlexKassel\LaravelWorklogManager\Commands;

use Illuminate\Console\Command;
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;

class WorklogPauseCommand extends Command
{
    protected $signature = 'worklog:pause
                            {--user= : Operator or user ID}
                            {--reason= : Reason for pausing}
                            {--tenant=default : Tenant client slug}
                            {--json : Output result in JSON format}';

    protected $description = 'Pause an active worklog session';

    public function handle(): int
    {
        $user = $this->option('user') ?: 'cli-user';
        $reason = $this->option('reason');
        $tenant = $this->option('tenant') ?: 'default';

        $context = WorklogManager::pauseSession(
            userId: $user,
            reason: $reason,
            clientSlug: $tenant
        );

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => 'paused',
                'session_id' => $context->sessionId,
                'user_id' => $context->userId,
                'reason' => $reason,
            ]));
            return 0;
        }

        $this->warn("Paused worklog session [{$context->sessionId}] for user [{$context->userId}].");
        return 0;
    }
}
