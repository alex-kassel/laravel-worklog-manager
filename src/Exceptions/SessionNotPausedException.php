<?php

namespace AlexKassel\LaravelWorklogManager\Exceptions;

class SessionNotPausedException extends WorklogException
{
    public function __construct(string $sessionId)
    {
        parent::__construct("Cannot resume worklog session '{$sessionId}': session is not currently paused.");
    }
}
