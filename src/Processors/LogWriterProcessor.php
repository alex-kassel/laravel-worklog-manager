<?php

namespace AlexKassel\LaravelWorklogManager\Processors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class LogWriterProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return false; // Non-critical log processor
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        if (function_exists('logger')) {
            logger()->info("Worklog session {$context->sessionId} [{$context->status}]", [
                'session_id' => $context->sessionId,
                'user_id' => $context->userId,
                'client_slug' => $context->clientSlug,
                'scope' => $context->scope,
                'active_seconds' => $context->activeSeconds,
                'outcome' => $context->outcome,
            ]);
        }

        return $next($context);
    }
}
