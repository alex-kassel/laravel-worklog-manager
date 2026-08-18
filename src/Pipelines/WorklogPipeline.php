<?php

namespace AlexKassel\LaravelWorklogManager\Pipelines;

use Closure;
use Throwable;
use Illuminate\Contracts\Container\Container;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogProcessorInterface;
use AlexKassel\LaravelWorklogManager\DTOs\WorklogContext;
use AlexKassel\LaravelWorklogManager\Exceptions\WorklogCriticalPipelineException;

class WorklogPipeline
{
    /**
     * @param Container $container
     * @param array<int, class-string<WorklogProcessorInterface>|WorklogProcessorInterface> $processors
     */
    public function __construct(
        protected Container $container,
        protected array $processors = []
    ) {}

    /**
     * Set processors array.
     *
     * @param array<int, class-string<WorklogProcessorInterface>|WorklogProcessorInterface> $processors
     * @return self
     */
    public function sendThrough(array $processors): self
    {
        $this->processors = $processors;
        return $this;
    }

    /**
     * Run the context through the pipeline.
     *
     * @param WorklogContext $context
     * @return WorklogContext
     */
    public function process(WorklogContext $context): WorklogContext
    {
        $pipeline = array_reduce(
            array_reverse($this->processors),
            function (Closure $next, $processor) {
                return function (WorklogContext $ctx) use ($next, $processor) {
                    /** @var WorklogProcessorInterface $instance */
                    $instance = is_string($processor) ? $this->container->make($processor) : $processor;

                    try {
                        return $instance->handle($ctx, $next);
                    } catch (Throwable $e) {
                        if ($instance->mustSucceed()) {
                            throw new WorklogCriticalPipelineException(get_class($instance), $e);
                        }

                        // Log warning for non-critical processors and continue execution
                        if (function_exists('logger')) {
                            logger()->warning("Non-critical worklog processor '" . get_class($instance) . "' failed: " . $e->getMessage());
                        }

                        return $next($ctx);
                    }
                };
            },
            fn (WorklogContext $ctx) => $ctx
        );

        return $pipeline($context);
    }
}
