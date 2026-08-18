<?php

namespace AlexKassel\LaravelWorklogManager\Exceptions;

class SessionAlreadyClosedException extends WorklogException
{
    public function __construct(string $sessionId)
    {
        parent::__construct("Cannot modify worklog session '{$sessionId}': session is already closed.");
    }
}
