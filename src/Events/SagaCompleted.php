<?php

namespace Webrek\Saga\Events;

use Webrek\Saga\SagaResult;

class SagaCompleted
{
    public function __construct(public readonly SagaResult $result) {}
}
