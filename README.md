# Laravel Worklog Manager

[![Latest Stable Version](https://img.shields.io/packagist/v/alex-kassel/laravel-worklog-manager.svg)](https://packagist.org/packages/alex-kassel/laravel-worklog-manager)
[![Total Downloads](https://img.shields.io/packagist/dt/alex-kassel/laravel-worklog-manager.svg)](https://packagist.org/packages/alex-kassel/laravel-worklog-manager)
[![License](https://img.shields.io/packagist/l/alex-kassel/laravel-worklog-manager.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%5E8.2-blue)](https://php.net)
[![Laravel Version](https://img.shields.io/badge/laravel-%5E10.0%20%7C%20%5E11.0%20%7C%20%5E12.0%20%7C%20%5E13.0-red)](https://laravel.com)

**Laravel Worklog Manager** (`alex-kassel/laravel-worklog-manager`) is a multichannel session, activity, and time-tracking pipeline engine for PHP 8.2+ and Laravel applications.

It ingests work session bounds, pause intervals, and execution metrics from multiple channels (Artisan CLI, Laravel Domain Events, Direct Facade API, and HMAC-signed HTTP Webhooks), routes payloads through a pluggable processor pipeline (`WorklogPipeline`), and outputs structured session logs to Markdown Docs-as-Code files (`worklog.md`), Eloquent SQL databases, CSV audit logs, and external webhooks simultaneously.

---

## Key Features

* **Multichannel Ingestion Equivalence:** Ingest signals identically via Artisan CLI (`php artisan worklog:*`), Laravel Domain Events, Direct Facade API, or HTTP Webhooks.
* **Pluggable Processor Pipeline (`WorklogPipeline`):** Chain-of-responsibility pipeline allowing developers to attach custom processors (`WorklogProcessorInterface`).
* **Fault Isolation (`mustSucceed`):** Critical processors (e.g. Markdown or DB persistence) halt execution on failure, while non-critical processors (e.g. Slack/Telegram notifications) are caught and logged without aborting active runs.
* **RFC 3339 & Timezone Engine:** Precise wall-clock duration math ($D_{\text{active}} = D_{\text{wall}} - D_{\text{pause}}$) with deterministic overlapping pause interval merging and explicit timezone offset output (`Europe/Berlin`).
* **Multi-Tenant Context Isolation:** Session stacks isolated per `user_id` / `client_slug`.
* **HMAC SHA-256 Webhook Security:** Secured HTTP endpoint with signature verification (`X-Worklog-Signature`) and timestamp freshness replay protection.

---

## High-Level Architecture

```text
Incoming Signal (CLI / Events / Facade API / Webhook)
                       │
                       ▼
            SignalNormalizer (DTO Mapping)
                       │
                       ▼
          WorklogPipeline (Processor Chain)
                       │
     ┌─────────────────┼─────────────────┬─────────────────┐
     ▼                 ▼                 ▼                 ▼
MarkdownWorklog    DatabaseWorklog    CsvWriterProcessor EventDispatcher
Processor          Processor                            Processor
(docs/worklog.md)  (Eloquent DB)      (Audit CSV)       (Domain Events)
```

---

## Installation

Install the package via Composer:

```bash
composer require alex-kassel/laravel-worklog-manager
```

### Configuration Publishing

Publish the package configuration file to `config/worklog-manager.php`:

```bash
php artisan vendor:publish --tag="worklog-manager-config"
```

---

## Quick Start & Usage

### 1. Artisan CLI Commands

Manage worklog sessions directly from the terminal or automated scripts:

```bash
# Start a new session
php artisan worklog:start --user=alex --scope=scraper-core --boundary="Phase 7 Diagnostics"

# Pause active session
php artisan worklog:pause --user=alex --reason="Break"

# Resume session
php artisan worklog:resume --user=alex

# Close session
php artisan worklog:close --user=alex --outcome="Diagnostics completed" --next="Initiate Phase 8"
```

Pass `--json` flag to receive structured JSON output:

```bash
php artisan worklog:start --user=alex --scope=scraper-core --json
```

---

### 2. Direct PHP Facade API (`WorklogManager`)

Use the `WorklogManager` facade inside your Laravel controllers, services, or jobs:

```php
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;

// Start session
$context = WorklogManager::startSession(
    userId: 'alex',
    scope: 'scraper-core',
    boundary: 'Database Schema Migration',
    clientSlug: 'tenant-alpha'
);

// Pause session
WorklogManager::pauseSession(userId: 'alex', reason: 'Lunch break');

// Resume session
WorklogManager::resumeSession(userId: 'alex');

// Close session with metrics
$finalContext = WorklogManager::closeSession(
    userId: 'alex',
    outcome: 'Migration successfully completed',
    nextAction: 'Run seeders',
    metrics: ['items_processed' => 1500]
);
```

---

### 3. HTTP Webhook Ingestion Channel

Post remote session signals to `POST /api/v1/worklog/webhook`.

#### Request Headers:
```http
Content-Type: application/json
X-Worklog-Signature: <HMAC-SHA256-SIGNATURE>
```

#### Sample JSON Payload:
```json
{
  "event": "session.closed",
  "timestamp": "2026-08-18T21:10:00+02:00",
  "user_id": "alex",
  "client_slug": "tenant-alpha",
  "scope": "scraper-core",
  "payload": {
    "outcome": "Spider run complete",
    "next_action": "Process normalization",
    "metrics": {
      "items_discovered": 150
    }
  }
}
```

---

## Custom Processor Creation

Implement `WorklogProcessorInterface` to add custom logging destinations (e.g. Telegram, S3, Elasticsearch):

```php
namespace App\WorklogProcessors;

use Closure;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;

class TelegramNotificationProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return false; // Non-critical processor
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        if ($context->status === 'CLOSED') {
            // Send notification to Telegram channel
        }

        return $next($context);
    }
}
```

Add your custom processor to `config/worklog-manager.php`:

```php
'pipeline' => [
    AlexKassel\LaravelWorklogManager\Processors\MarkdownWorklogProcessor::class,
    App\WorklogProcessors\TelegramNotificationProcessor::class,
],
```

---

## Testing

Run the package test suite:

```bash
composer test
```

---

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
