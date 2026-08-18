<?php

namespace AlexKassel\LaravelWorklogManager\Processors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class CsvWriterProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return false; // Non-critical audit log processor
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        $dir = config('worklog-manager.storage.audit_csv_path', storage_path('worklogs'));
        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }

        $csvFile = $dir . '/audit-' . date('Y-m') . '.csv';
        $writeHeader = !file_exists($csvFile);

        $fp = @fopen($csvFile, 'a');
        if ($fp) {
            if ($writeHeader) {
                fputcsv($fp, ['timestamp', 'session_id', 'user_id', 'client_slug', 'scope', 'status', 'active_seconds', 'wall_seconds', 'pause_seconds', 'outcome']);
            }

            fputcsv($fp, [
                date(DATE_RFC3339),
                $context->sessionId,
                $context->userId,
                $context->clientSlug,
                $context->scope,
                $context->status,
                $context->activeSeconds,
                $context->wallClockSeconds,
                $context->pauseSeconds,
                $context->outcome ?? '',
            ]);

            fclose($fp);
        }

        return $next($context);
    }
}
