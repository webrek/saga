<?php

namespace Webrek\Saga\Laravel;

use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\Laravel\Models\SagaRun;
use Webrek\Saga\SagaRecord;

/**
 * Records each saga run as a row in the journal table.
 */
final class EloquentSagaStore implements SagaStore
{
    public function record(SagaRecord $record): void
    {
        SagaRun::query()->create([
            'id' => $record->id,
            'name' => $record->name,
            'status' => $record->status->value,
            'completed_steps' => $record->completedSteps,
            'context' => $record->context,
            'failed_step' => $record->failedStep,
            'error' => $record->error,
            'compensation_errors' => $record->compensationErrors === [] ? null : $record->compensationErrors,
        ]);
    }
}
