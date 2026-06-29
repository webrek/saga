<?php

namespace Webrek\Saga\Contracts;

/**
 * Minimal event sink. The core dispatches plain event objects through this; the
 * Laravel bridge forwards them to the framework's dispatcher.
 */
interface EventDispatcher
{
    public function dispatch(object $event): void;
}
