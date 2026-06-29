<?php

namespace Webrek\Saga\Laravel;

use Illuminate\Contracts\Events\Dispatcher;
use Webrek\Saga\Contracts\EventDispatcher;

/**
 * Forwards core saga events to Laravel's event dispatcher.
 */
final class LaravelEventDispatcher implements EventDispatcher
{
    public function __construct(private readonly Dispatcher $events) {}

    public function dispatch(object $event): void
    {
        $this->events->dispatch($event);
    }
}
