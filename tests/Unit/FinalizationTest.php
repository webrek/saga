<?php

namespace Webrek\Saga\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webrek\Saga\Contracts\EventDispatcher;
use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\Exceptions\SagaFinalizationException;
use Webrek\Saga\Saga;
use Webrek\Saga\SagaRecord;
use Webrek\Saga\SagaRunner;
use Webrek\Saga\SagaStatus;
use Webrek\Saga\Tests\Support\ArraySagaStore;

class FinalizationTest extends TestCase
{
    private function failingStore(): SagaStore
    {
        return new class implements SagaStore
        {
            public function record(SagaRecord $record): void
            {
                throw new RuntimeException('journal unavailable');
            }
        };
    }

    public function test_journal_failure_preserves_original_business_failure_and_compensations(): void
    {
        $original = new RuntimeException('business failure');
        $log = [];

        try {
            (new Saga(new SagaRunner(store: $this->failingStore())))->for('checkout')
                ->step('charge', function () use (&$log): void {
                    $log[] = 'charge';
                },
                    compensate: function () use (&$log): void {
                        $log[] = 'refund';
                    })
                ->step('ship', fn () => throw $original)
                ->run();
            $this->fail('Expected the journal failure.');
        } catch (SagaFinalizationException $e) {
            $this->assertSame('journal', $e->stage);
            $this->assertSame('journal unavailable', $e->getPrevious()?->getMessage());
            $this->assertSame($original, $e->result->failure);
            $this->assertSame('ship', $e->result->failedStep);
            $this->assertSame(SagaStatus::Compensated, $e->result->status);
            $this->assertSame(['charge', 'refund'], $log);
        }
    }

    public function test_journal_failure_preserves_completed_result_without_compensating_or_repeating(): void
    {
        $calls = 0;

        try {
            (new Saga(new SagaRunner(store: $this->failingStore())))->for('checkout')
                ->step('charge', function () use (&$calls): void {
                    $calls++;
                },
                    compensate: function () use (&$calls): void {
                        $calls += 100;
                    })
                ->run();
            $this->fail('Expected the journal failure.');
        } catch (SagaFinalizationException $e) {
            $this->assertSame(SagaStatus::Completed, $e->result->status);
            $this->assertSame(['charge'], $e->result->completedSteps);
            $this->assertNull($e->result->failure);
            $this->assertSame(1, $calls);
        }
    }

    public function test_journal_failure_preserves_failed_compensation_details(): void
    {
        try {
            (new Saga(new SagaRunner(store: $this->failingStore())))->for('checkout')
                ->step('charge', fn () => null, compensate: fn () => throw new RuntimeException('refund failed'))
                ->step('ship', fn () => throw new RuntimeException('shipping failed'))
                ->run();
            $this->fail('Expected the journal failure.');
        } catch (SagaFinalizationException $e) {
            $this->assertTrue($e->result->needsAttention());
            $this->assertSame(['charge: refund failed'], $e->result->compensationErrors);
            $this->assertSame('shipping failed', $e->result->failure?->getMessage());
        }
    }

    public function test_listener_failure_preserves_result_and_does_not_repeat_journaling(): void
    {
        $events = new class implements EventDispatcher
        {
            public function dispatch(object $event): void
            {
                throw new RuntimeException('listener unavailable');
            }
        };
        $store = new ArraySagaStore;

        try {
            (new Saga(new SagaRunner($events, $store)))->for('checkout')->step('charge', fn () => null)->run();
            $this->fail('Expected the listener failure.');
        } catch (SagaFinalizationException $e) {
            $this->assertSame('event', $e->stage);
            $this->assertSame('listener unavailable', $e->getPrevious()?->getMessage());
            $this->assertTrue($e->result->isCompleted());
            $this->assertSame($e->result->id, $store->last()?->id);
        }
    }
}
