<?php

namespace Webrek\Saga;

use Closure;

/**
 * One step of a saga: a forward action and an optional compensation that undoes
 * it if a later step fails.
 */
final class Step
{
    /**
     * @param  Closure(SagaContext): mixed  $action
     * @param  (Closure(SagaContext): mixed)|null  $compensation
     */
    public function __construct(
        public readonly string $name,
        public readonly Closure $action,
        public readonly ?Closure $compensation = null,
    ) {}

    public function run(SagaContext $context): void
    {
        ($this->action)($context);
    }

    public function compensate(SagaContext $context): void
    {
        if ($this->compensation !== null) {
            ($this->compensation)($context);
        }
    }
}
