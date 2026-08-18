<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Timezone
    |--------------------------------------------------------------------------
    |
    | The default timezone used for formatting RFC 3339 timestamps in
    | Markdown files, logs, and Webhook payloads.
    |
    */

    'timezone' => env('WORKLOG_TIMEZONE', 'Europe/Berlin'),

    /*
    |--------------------------------------------------------------------------
    | Worklog Pipeline Processors
    |--------------------------------------------------------------------------
    |
    | Ordered list of processor classes implementing WorklogProcessorInterface
    | through which all WorklogContext DTOs flow.
    |
    */

    'pipeline' => [
        AlexKassel\LaravelWorklogManager\Processors\MarkdownWorklogProcessor::class,
        AlexKassel\LaravelWorklogManager\Processors\DatabaseWorklogProcessor::class,
        AlexKassel\LaravelWorklogManager\Processors\EventDispatcherProcessor::class,
        AlexKassel\LaravelWorklogManager\Processors\CsvWriterProcessor::class,
        AlexKassel\LaravelWorklogManager\Processors\LogWriterProcessor::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Ingestion Configuration
    |--------------------------------------------------------------------------
    |
    | HMAC SHA-256 secret and timestamp freshness tolerance window (in seconds)
    | for incoming webhooks on POST /api/v1/worklog/webhook.
    |
    */

    'webhook' => [
        'secret' => env('WORKLOG_WEBHOOK_SECRET', ''),
        'tolerance_seconds' => (int) env('WORKLOG_WEBHOOK_TOLERANCE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database & Storage Settings
    |--------------------------------------------------------------------------
    |
    */

    'database' => [
        'sessions_table' => 'worklog_sessions',
        'pauses_table' => 'worklog_pauses',
    ],

    'storage' => [
        'audit_csv_path' => storage_path('worklogs'),
    ],

];
