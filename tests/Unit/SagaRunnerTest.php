<?php

namespace Webrek\Saga\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webrek\Saga\Events\SagaCompensated;
use Webrek\Saga\Events\SagaCompensationFailed;
use Webrek\Saga\Events\SagaCompleted;
use Webrek\Saga\Saga;
use Webrek\Saga\SagaContext;
use Webrek\Saga\SagaRunner;
use Webrek\Saga\SagaStatus;
use Webrek\Saga\Tests\Support\ArraySagaStore;
use Webrek\Saga\Tests\Support\CollectingDispatcher;

class SagaRunnerTest extends TestCase
{
    /** @var list<string> */
    private array $log = [];

    private function saga(?CollectingDispatcher $events = null, ?ArraySagaStore $store = null): Saga
    {
        return new Saga(new SagaRunner($events ?? new CollectingDispatcher, $store ?? new ArraySagaStore));
    }

    public function test_all_steps_run_in_order_and_context_flows(): void
    {
        $events = new CollectingDispatcher;

        $result = $this->saga($events)->for('checkout', ['order' => 7])
            ->step('charge', function (SagaContext $c): void {
                $this->log[] = 'charge';
                $c->set('charge_id', 'ch_' . $c->get('order'));
            })
            ->step('ship', function (SagaContext $c): void {
                $this->log[] = 'ship:' . $c->get('charge_id');
            })
            ->run();

        $this->assertTrue($result->isCompleted());
        $this->assertSame(['charge', 'ship:ch_7'], $this->log);
        $this->assertSame(['charge', 'ship'], $result->completedSteps);
        $this->assertTrue($events->has(SagaCompleted::class));
    }

    public function test_a_failure_compensates_completed_steps_in_reverse(): void
    {
        $events = new CollectingDispatcher;

        $result = $this->saga($events)->for('checkout')
            ->step('charge', fn () => $this->log[] = 'charge', compensate: fn () => $this->log[] = 'refund')
            ->step('reserve', fn () => $this->log[] = 'reserve', compensate: fn () => $this->log[] = 'release')
            ->step('ship', function (): void {
                throw new RuntimeException('carrier down');
            })
            ->run();

        $this->assertSame(SagaStatus::Compensated, $result->status);
        $this->assertSame('ship', $result->failedStep);
        $this->assertSame('carrier down', $result->failure?->getMessage());
        // charge, reserve forward; then release, refund in reverse. ship never compensates (it never completed).
        $this->assertSame(['charge', 'reserve', 'release', 'refund'], $this->log);
        $this->assertTrue($events->has(SagaCompensated::class));
    }

    public function test_a_failing_compensation_yields_compensation_failed(): void
    {
        $events = new CollectingDispatcher;

        $result = $this->saga($events)->for('checkout')
            ->step('charge', fn () => null, compensate: function (): void {
                throw new RuntimeException('refund API down');
            })
            ->step('ship', function (): void {
                throw new RuntimeException('carrier down');
            })
            ->run();

        $this->assertSame(SagaStatus::CompensationFailed, $result->status);
        $this->assertTrue($result->needsAttention());
        $this->assertSame(['charge: refund API down'], $result->compensationErrors);
        $this->assertTrue($events->has(SagaCompensationFailed::class));
    }

    public function test_it_records_the_run_in_the_store(): void
    {
        $store = new ArraySagaStore;

        $this->saga(null, $store)->for('checkout', ['order' => 1])
            ->step('charge', fn () => null)
            ->run();

        $record = $store->last();
        $this->assertNotNull($record);
        $this->assertSame('checkout', $record->name);
        $this->assertSame(SagaStatus::Completed, $record->status);
        $this->assertSame(['charge'], $record->completedSteps);
        $this->assertSame(['order' => 1], $record->context);
    }
}
