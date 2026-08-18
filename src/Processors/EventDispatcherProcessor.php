<?php

namespace AlexKassel\LaravelWorklogManager\Processors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class EventDispatcherProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return true;
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        if (function_exists('event')) {
            event("worklog.session.{$context->status}", [$context]);
        }

        return $next($context);
    }
}
