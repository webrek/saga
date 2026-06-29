<?php

namespace Webrek\Saga;

use Throwable;

/**
 * The outcome of a saga run.
 */
final class SagaResult
{
    /**
     * @param  list<string>  $completedSteps  steps that ran (before any failure)
     * @param  list<string>  $compensationErrors  messages from compensations that failed
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly SagaStatus $status,
        public readonly SagaContext $context,
        public readonly array $completedSteps = [],
        public readonly ?Throwable $failure = null,
        public readonly ?string $failedStep = null,
        public readonly array $compensationErrors = [],
    ) {}

    public function isCompleted(): bool
    {
        return $this->status === SagaStatus::Completed;
    }

    public function isCompensated(): bool
    {
        return $this->status === SagaStatus::Compensated;
    }

    public function needsAttention(): bool
    {
        return $this->status === SagaStatus::CompensationFailed;
    }

    public function toRecord(): SagaRecord
    {
        return new SagaRecord(
            $this->id,
            $this->name,
            $this->status,
            $this->completedSteps,
            $this->context->all(),
            $this->failedStep,
            $this->failure?->getMessage(),
            $this->compensationErrors,
        );
    }
}
