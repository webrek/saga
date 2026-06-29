<?php

namespace Webrek\Saga\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Webrek\Saga\Contracts\EventDispatcher;
use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\Saga;
use Webrek\Saga\SagaRunner;
use Webrek\Saga\Stores\NullStore;

class SagaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/saga.php', 'saga');

        $this->app->singleton(EventDispatcher::class, fn (Application $app): EventDispatcher => new LaravelEventDispatcher($app['events']));

        $this->app->singleton(SagaStore::class, fn (Application $app): SagaStore => $app['config']->get('saga.journal', true)
            ? new EloquentSagaStore
            : new NullStore);

        $this->app->singleton(SagaRunner::class, fn (Application $app): SagaRunner => new SagaRunner(
            $app->make(EventDispatcher::class),
            $app->make(SagaStore::class),
        ));

        $this->app->singleton('saga', fn (Application $app): Saga => new Saga($app->make(SagaRunner::class)));
        $this->app->alias('saga', Saga::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/saga.php' => $this->app->configPath('saga.php'),
            ], 'saga-config');

            $this->publishes([
                __DIR__ . '/../../database/migrations/create_sagas_table.php.stub' => $this->app->databasePath('migrations/' . date('Y_m_d_His') . '_create_sagas_table.php'),
            ], 'saga-migrations');
        }
    }
}
