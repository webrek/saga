<?php

namespace Webrek\Saga\Events;

use Webrek\Saga\SagaResult;

class SagaCompensated
{
    public function __construct(public readonly SagaResult $result) {}
}
