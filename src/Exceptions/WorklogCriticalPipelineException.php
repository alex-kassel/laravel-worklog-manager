<?php

namespace AlexKassel\LaravelWorklogManager\Exceptions;

use Throwable;

class WorklogCriticalPipelineException extends WorklogException
{
    public function __construct(string $processorClass, Throwable $previous)
    {
        parent::__construct(
            "Critical worklog processor '{$processorClass}' failed: " . $previous->getMessage(),
            0,
            $previous
        );
    }
}
