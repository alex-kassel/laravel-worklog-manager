<?php

namespace AlexKassel\LaravelWorklogManager\Processors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;
use AlexKassel\LaravelWorklogManager\Engines\WorklogTimeEngine;

class MarkdownWorklogProcessor implements WorklogProcessorInterface
{
    public function __construct(
        protected WorklogTimeEngine $timeEngine
    ) {}

    public function mustSucceed(): bool
    {
        return true; // Critical core processor for Docs-as-Code
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        if ($context->status === 'CLOSED') {
            $basePath = base_path("docs/{$context->scope}/worklog.md");
            if (!file_exists(dirname($basePath))) {
                @mkdir(dirname($basePath), 0755, true);
            }

            $dateStr = $context->closedAt ? $context->closedAt->format('Y-m-d') : date('Y-m-d');
            $startStr = $this->timeEngine->formatRfc3339($context->startedAt);
            $endStr = $context->closedAt ? $this->timeEngine->formatRfc3339($context->closedAt) : $startStr;
            $activeHms = $this->timeEngine->formatHms($context->activeSeconds);
            $wallHms = $this->timeEngine->formatHms($context->wallClockSeconds);
            $pauseHms = $this->timeEngine->formatHms($context->pauseSeconds);

            $block = "\n---\n\n" .
                "### Session {$context->sessionId}: {$dateStr} — " . ($context->boundary ?? 'Session Block') . "\n\n" .
                "- **Start Time**: `{$startStr}`\n" .
                "- **End Time**: `{$endStr}`\n" .
                "- **Net Duration**: `{$activeHms}` (Wall: `{$wallHms}`, Pauses: `{$pauseHms}`)\n" .
                "- **Owner**: `{$context->userId}`\n" .
                "- **Goal**: " . ($context->boundary ?? 'N/A') . "\n\n" .
                "#### Activities & Key Decisions\n";

            if (!empty($context->metrics)) {
                foreach ($context->metrics as $key => $val) {
                    $block .= "- [x] Metric `{$key}`: {$val}\n";
                }
            } else {
                $block .= "- [x] Completed work session activities.\n";
            }

            $block .= "\n#### Decision Boundary & Next Actions\n" .
                "- **`decision_boundary`**: " . ($context->outcome ?? 'Session successfully completed.') . "\n" .
                "- **Next Action**: " . ($context->nextAction ?? 'Proceed with next phase.') . "\n";

            @file_put_contents($basePath, $block, FILE_APPEND | LOCK_EX);
        }

        return $next($context);
    }
}
