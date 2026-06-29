<?php

namespace Webrek\Saga\Tests\Support;

use Webrek\Saga\Contracts\EventDispatcher;

final class CollectingDispatcher implements EventDispatcher
{
    /** @var list<object> */
    public array $events = [];

    public function dispatch(object $event): void
    {
        $this->events[] = $event;
    }

    public function has(string $class): bool
    {
        foreach ($this->events as $event) {
            if ($event instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
