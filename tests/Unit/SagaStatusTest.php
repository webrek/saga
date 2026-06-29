<?php

namespace Webrek\Saga\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Saga\SagaStatus;

class SagaStatusTest extends TestCase
{
    public function test_is_successful(): void
    {
        $this->assertTrue(SagaStatus::Completed->isSuccessful());
        $this->assertFalse(SagaStatus::Compensated->isSuccessful());
        $this->assertFalse(SagaStatus::CompensationFailed->isSuccessful());
    }

    public function test_needs_attention(): void
    {
        $this->assertTrue(SagaStatus::CompensationFailed->needsAttention());
        $this->assertFalse(SagaStatus::Completed->needsAttention());
        $this->assertFalse(SagaStatus::Compensated->needsAttention());
    }
}
