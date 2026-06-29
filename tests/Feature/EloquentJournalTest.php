<?php

namespace Webrek\Saga\Tests\Feature;

use Illuminate\Support\Facades\Event;
use RuntimeException;
use Webrek\Saga\Events\SagaCompensated;
use Webrek\Saga\Laravel\Facades\Saga;
use Webrek\Saga\SagaContext;
use Webrek\Saga\Tests\TestCase;

class EloquentJournalTest extends TestCase
{
    public function test_a_completed_saga_is_journaled(): void
    {
        $result = Saga::for('checkout', ['order' => 5])
            ->step('charge', fn (SagaContext $c) => $c->set('charge_id', 'ch_5'))
            ->step('ship', fn () => null)
            ->run();

        $this->assertTrue($result->isCompleted());
        $this->assertDatabaseHas('sagas', [
            'id' => $result->id,
            'name' => 'checkout',
            'status' => 'completed',
        ]);
    }

    public function test_a_compensated_saga_is_journaled_and_fires_an_event(): void
    {
        Event::fake([SagaCompensated::class]);

        $result = Saga::for('checkout')
            ->step('charge', fn () => null, compensate: fn () => null)
            ->step('ship', function (): void {
                throw new RuntimeException('carrier down');
            })
            ->run();

        $this->assertTrue($result->isCompensated());
        $this->assertDatabaseHas('sagas', [
            'id' => $result->id,
            'status' => 'compensated',
            'failed_step' => 'ship',
        ]);

        Event::assertDispatched(SagaCompensated::class);
    }

    public function test_journaling_can_be_disabled(): void
    {
        // The store binding reads config lazily, so disabling it before the
        // first saga runs is enough.
        config()->set('saga.journal', false);

        Saga::for('checkout')->step('charge', fn () => null)->run();

        $this->assertDatabaseCount('sagas', 0);
    }
}
