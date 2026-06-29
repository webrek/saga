<?php

namespace Webrek\Saga\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Webrek\Saga\Laravel\SagaServiceProvider;

/**
 * Base for the Laravel-bridge tests. The pure-core tests under tests/Unit
 * extend PHPUnit's TestCase directly.
 */
abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sagas', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->index();
            $table->string('status');
            $table->json('completed_steps');
            $table->json('context');
            $table->string('failed_step')->nullable();
            $table->text('error')->nullable();
            $table->json('compensation_errors')->nullable();
            $table->timestamps();
            $table->index('status');
        });
    }

    protected function getPackageProviders($app): array
    {
        return [SagaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
