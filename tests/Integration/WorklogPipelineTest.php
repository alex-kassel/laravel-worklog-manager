<?php

namespace AlexKassel\LaravelWorklogManager\Tests\Integration;

use Closure;
use DateTimeImmutable;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;
use AlexKassel\LaravelWorklogManager\Exceptions\WorklogCriticalPipelineException;
use AlexKassel\LaravelWorklogManager\Pipelines\WorklogPipeline;

class DummyCriticalProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return true;
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        throw new \RuntimeException("Failing critical processor");
    }
}

class DummyNonCriticalProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return false;
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        throw new \RuntimeException("Failing non-critical processor");
    }
}

class DummySuccessProcessor implements WorklogProcessorInterface
{
    public function mustSucceed(): bool
    {
        return true;
    }

    public function handle(WorklogContext $context, Closure $next): WorklogContext
    {
        return $next($context->with(['outcome' => 'Processed by SuccessProcessor']));
    }
}

class WorklogPipelineTest extends TestCase
{
    protected WorklogPipeline $pipeline;
    protected WorklogContext $context;

    protected function setUp(): void
    {
        parent::setUp();
        $container = new Container();
        $this->pipeline = new WorklogPipeline($container);

        $this->context = new WorklogContext(
            sessionId: 'S-001',
            userId: 'alex',
            clientSlug: 'default',
            scope: 'test',
            status: 'CLOSED',
            boundary: 'Testing pipeline',
            startedAt: new DateTimeImmutable('now')
        );
    }

    public function test_critical_processor_failure_halts_pipeline_with_exception(): void
    {
        $this->expectException(WorklogCriticalPipelineException::class);

        $this->pipeline
            ->sendThrough([DummyCriticalProcessor::class])
            ->process($this->context);
    }

    public function test_non_critical_processor_failure_is_isolated_and_pipeline_continues(): void
    {
        $result = $this->pipeline
            ->sendThrough([
                DummyNonCriticalProcessor::class,
                DummySuccessProcessor::class,
            ])
            ->process($this->context);

        $this->assertEquals('Processed by SuccessProcessor', $result->outcome);
    }
}
