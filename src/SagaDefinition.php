<?php

namespace Webrek\Saga;

use Closure;

/**
 * A fluent builder for a saga: name it, add steps with their compensations, then
 * run it.
 */
final class SagaDefinition
{
    /** @var list<Step> */
    private array $steps = [];

    public function __construct(
        public readonly string $name,
        private readonly SagaRunner $runner,
        private readonly SagaContext $context,
    ) {}

    /**
     * @param  Closure(SagaContext): mixed  $action
     * @param  (Closure(SagaContext): mixed)|null  $compensate
     */
    public function step(string $name, Closure $action, ?Closure $compensate = null): static
    {
        $this->steps[] = new Step($name, $action, $compensate);

        return $this;
    }

    public function run(): SagaResult
    {
        return $this->runner->run($this->name, $this->steps, $this->context);
    }

    /**
     * @return list<Step>
     */
    public function steps(): array
    {
        return $this->steps;
    }
}
