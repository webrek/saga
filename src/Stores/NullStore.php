<?php

namespace Webrek\Saga\Stores;

use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\SagaRecord;

/**
 * Records nothing. The default when no store is provided.
 */
final class NullStore implements SagaStore
{
    public function record(SagaRecord $record): void
    {
        //
    }
}
