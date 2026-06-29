<?php

namespace Webrek\Saga\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Webrek\Saga\SagaDefinition for(string $name, array<string, mixed> $context = [])
 *
 * @see \Webrek\Saga\Saga
 */
class Saga extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'saga';
    }
}
