<?php

namespace Webrek\Saga;

/**
 * Entry point: start a saga definition bound to the configured runner.
 */
final class Saga
{
    public function __construct(private readonly SagaRunner $runner) {}

    /**
     * @param  array<string, mixed>  $context  initial shared data
     */
    public function for(string $name, array $context = []): SagaDefinition
    {
        return new SagaDefinition($name, $this->runner, new SagaContext($context));
    }
}
