<?php

namespace Webrek\Saga\Events;

use Webrek\Saga\Contracts\EventDispatcher;

/**
 * Drops every event. The default when no dispatcher is provided.
 */
final class NullDispatcher implements EventDispatcher
{
    public function dispatch(object $event): void
    {
        //
    }
}
