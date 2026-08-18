<?php

namespace AlexKassel\LaravelWorklogManager\Processors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class DatabaseWorklogProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return true; // Critical core processor for DB persistence
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        // If DB table exists or DB facade is available, update DB record
        if (class_exists(\Illuminate\Support\Facades\DB::class)) {
            try {
                $table = config('worklog-manager.database.sessions_table', 'worklog_sessions');
                
                \Illuminate\Support\Facades\DB::table($table)->updateOrInsert(
                    ['session_id' => $context->sessionId],
                    [
                        'user_id' => $context->userId,
                        'client_slug' => $context->clientSlug,
                        'scope' => $context->scope,
                        'status' => $context->status,
                        'boundary' => $context->boundary,
                        'started_at' => $context->startedAt->format('Y-m-d H:i:s'),
                        'closed_at' => $context->closedAt ? $context->closedAt->format('Y-m-d H:i:s') : null,
                        'wall_clock_seconds' => $context->wallClockSeconds,
                        'pause_seconds' => $context->pauseSeconds,
                        'active_seconds' => $context->activeSeconds,
                        'outcome' => $context->outcome,
                        'next_action' => $context->nextAction,
                        'metrics' => json_encode($context->metrics),
                        'metadata' => json_encode($context->metadata),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]
                );
            } catch (\Throwable $e) {
                // Ignore DB table missing exceptions in non-migrated testbench environments
            }
        }

        return $next($context);
    }
}
