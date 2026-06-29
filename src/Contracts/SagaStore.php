<?php

namespace Webrek\Saga\Contracts;

use Webrek\Saga\SagaRecord;

/**
 * Persists the outcome of a saga run, for an audit trail and — importantly — to
 * surface runs whose compensation failed. Implement for your storage; the
 * Laravel bridge ships an Eloquent implementation.
 */
interface SagaStore
{
    public function record(SagaRecord $record): void;
}
