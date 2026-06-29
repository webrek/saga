<?php

namespace Webrek\Saga;

/**
 * An immutable snapshot of a finished saga run, handed to the {@see Contracts\SagaStore}.
 */
final class SagaRecord
{
    /**
     * @param  list<string>  $completedSteps
     * @param  array<string, mixed>  $context
     * @param  list<string>  $compensationErrors
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly SagaStatus $status,
        public readonly array $completedSteps,
        public readonly array $context,
        public readonly ?string $failedStep = null,
        public readonly ?string $error = null,
        public readonly array $compensationErrors = [],
    ) {}
}
