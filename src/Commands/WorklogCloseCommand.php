<?php

namespace AlexKassel\LaravelWorklogManager\Commands;

use Illuminate\Console\Command;
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;

class WorklogCloseCommand extends Command
{
    protected $signature = 'worklog:close
                            {--user= : Operator or user ID}
                            {--outcome= : Outcome description}
                            {--next= : Next action instruction}
                            {--tenant=default : Tenant client slug}
                            {--json : Output result in JSON format}';

    protected $description = 'Close an active worklog session';

    public function handle(): int
    {
        $user = $this->option('user') ?: 'cli-user';
        $outcome = $this->option('outcome') ?: 'Session closed successfully.';
        $next = $this->option('next');
        $tenant = $this->option('tenant') ?: 'default';

        $context = WorklogManager::closeSession(
            userId: $user,
            outcome: $outcome,
            nextAction: $next,
            clientSlug: $tenant
        );

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => 'closed',
                'session_id' => $context->sessionId,
                'user_id' => $context->userId,
                'active_seconds' => $context->activeSeconds,
                'outcome' => $context->outcome,
            ]));
            return 0;
        }

        $this->info("Closed worklog session [{$context->sessionId}] for user [{$context->userId}]. Active duration: {$context->activeSeconds}s.");
        return 0;
    }
}
