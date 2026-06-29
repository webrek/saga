<?php

namespace Webrek\Saga\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Saga\SagaContext;

class SagaContextTest extends TestCase
{
    public function test_get_set_has_and_all(): void
    {
        $context = new SagaContext(['a' => 1]);

        $this->assertSame(1, $context->get('a'));
        $this->assertSame('def', $context->get('missing', 'def'));
        $this->assertTrue($context->has('a'));
        $this->assertFalse($context->has('b'));

        $context->set('b', 2);
        $this->assertSame(['a' => 1, 'b' => 2], $context->all());
    }

    public function test_array_access(): void
    {
        $context = new SagaContext;

        $context['x'] = 9;
        $this->assertSame(9, $context['x']);
        $this->assertTrue(isset($context['x']));

        unset($context['x']);
        $this->assertFalse(isset($context['x']));
    }
}
