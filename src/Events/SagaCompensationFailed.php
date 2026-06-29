<?php

namespace Webrek\Saga\Events;

use Webrek\Saga\SagaResult;

/**
 * A step failed and at least one compensation also failed: the saga left the
 * system partially changed and needs manual intervention.
 */
class SagaCompensationFailed
{
    public function __construct(public readonly SagaResult $result) {}
}
