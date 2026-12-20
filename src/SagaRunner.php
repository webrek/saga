<?php

namespace Webrek\Saga;

use Throwable;
use Webrek\Saga\Contracts\EventDispatcher;
use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\Events\NullDispatcher;
use Webrek\Saga\Events\SagaCompensated;
use Webrek\Saga\Events\SagaCompensationFailed;
use Webrek\Saga\Events\SagaCompleted;
use Webrek\Saga\Exceptions\SagaFinalizationException;
use Webrek\Saga\Stores\NullStore;
use Webrek\Saga\Support\Uuid;

/**
 * Executes a saga's steps in order. If a step throws, it compensates every
 * already-completed step in reverse order, then returns a result describing
 * what happened. The original exception is never swallowed — it travels on the
 * result.
 */
final class SagaRunner
{
    public function __construct(
        private readonly EventDispatcher $events = new NullDispatcher,
        private readonly SagaStore $store = new NullStore,
    ) {}

    /**
     * @param  list<Step>  $steps
     */
    public function run(string $name, array $steps, SagaContext $context): SagaResult
    {
        $id = Uuid::v4();
        /** @var list<Step> $completed */
        $completed = [];

        foreach ($steps as $step) {
            try {
                $step->run($context);
                $completed[] = $step;
            } catch (Throwable $failure) {
                return $this->rollBack($id, $name, $context, $completed, $step, $failure);
            }
        }

        $result = new SagaResult($id, $name, SagaStatus::Completed, $context, $this->names($completed));
        $this->finish($result, new SagaCompleted($result));

        return $result;
    }

    /**
     * @param  list<Step>  $completed
     */
    private function rollBack(string $id, string $name, SagaContext $context, array $completed, Step $failedAt, Throwable $failure): SagaResult
    {
        $errors = [];

        foreach (array_reverse($completed) as $step) {
            try {
                $step->compensate($context);
            } catch (Throwable $compensationFailure) {
                $errors[] = "{$step->name}: {$compensationFailure->getMessage()}";
            }
        }

        $status = $errors === [] ? SagaStatus::Compensated : SagaStatus::CompensationFailed;

        $result = new SagaResult($id, $name, $status, $context, $this->names($completed), $failure, $failedAt->name, $errors);

        $this->finish($result, $errors === [] ? new SagaCompensated($result) : new SagaCompensationFailed($result));

        return $result;
    }

    private function finish(SagaResult $result, object $event): void
    {
        try {
            $this->store->record($result->toRecord());
        } catch (Throwable $failure) {
            throw new SagaFinalizationException($result, 'journal', $failure);
        }

        try {
            $this->events->dispatch($event);
        } catch (Throwable $failure) {
            throw new SagaFinalizationException($result, 'event', $failure);
        }
    }

    /**
     * @param  list<Step>  $steps
     * @return list<string>
     */
    private function names(array $steps): array
    {
        return array_map(fn (Step $step): string => $step->name, $steps);
    }
}
