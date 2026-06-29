<?php

namespace Webrek\Saga\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Saga\Saga;
use Webrek\Saga\SagaRunner;
use Webrek\Saga\Tests\Support\ArraySagaStore;
use Webrek\Saga\Tests\Support\CollectingDispatcher;

class SagaDefinitionTest extends TestCase
{
    public function test_it_collects_steps(): void
    {
        $saga = new Saga(new SagaRunner(new CollectingDispatcher, new ArraySagaStore));

        $definition = $saga->for('checkout')
            ->step('charge', fn () => null)
            ->step('ship', fn () => null);

        $this->assertSame('checkout', $definition->name);
        $this->assertCount(2, $definition->steps());
        $this->assertSame('charge', $definition->steps()[0]->name);
    }

    public function test_a_completed_step_without_a_compensation_is_skipped_on_rollback(): void
    {
        $log = [];
        $saga = new Saga(new SagaRunner(new CollectingDispatcher, new ArraySagaStore));

        $result = $saga->for('checkout')
            ->step('audit', function () use (&$log): void {
                $log[] = 'audit';   // no compensation
            })
            ->step('charge', fn () => null, compensate: function () use (&$log): void {
                $log[] = 'refund';
            })
            ->step('ship', function (): void {
                throw new \RuntimeException('down');
            })
            ->run();

        $this->assertTrue($result->isCompensated());
        // Only "charge" compensates; "audit" has no compensation and is skipped.
        $this->assertSame(['audit', 'refund'], $log);
    }
}
