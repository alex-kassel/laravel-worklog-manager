<?php

namespace AlexKassel\LaravelWorklogManager\Contracts;

use Closure;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

interface WorklogProcessorInterface
{
    /**
     * Process the worklog context through the pipeline.
     *
     * @param WorklogContext $context
     * @param Closure(WorklogContext): WorklogContext $next
     * @return WorklogContext
     */
    public function handle(WorklogContext $context, Closure $next): WorklogContext;

    /**
     * Whether failure of this processor should halt the entire pipeline.
     *
     * @return bool
     */
    public function mustSucceed(): bool;
}
