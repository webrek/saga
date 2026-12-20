# Saga

[![Latest Version](https://img.shields.io/github/v/tag/webrek/saga?sort=semver&label=versión&style=flat-square)](https://github.com/webrek/saga/releases)
[![Tests](https://img.shields.io/github/actions/workflow/status/webrek/saga/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/webrek/saga/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/php-%5E8.2-777bb4?style=flat-square)](https://php.net)
[![License](https://img.shields.io/github/license/webrek/saga?style=flat-square)](LICENSE)

Run **multi-step** processes and, if one fails midway, **undo the previous ones**
through their compensation — in reverse order. The saga pattern, for when an
operation touches several services and there's no database transaction that
spans them all.

A **framework-independent core** (plain PHP) with an **optional Laravel bridge**
(Eloquent journal, events, facade).

```php
use Webrek\Saga\Laravel\Facades\Saga;
use Webrek\Saga\SagaContext;

$resultado = Saga::for('checkout', ['order_id' => 42])
    ->step('cobrar',
        fn (SagaContext $c) => $c->set('cargo', $pago->charge($c['order_id'])),
        compensate: fn (SagaContext $c) => $pago->refund($c['cargo']))
    ->step('apartar',
        fn (SagaContext $c) => $inventario->reserve($c['order_id']),
        compensate: fn (SagaContext $c) => $inventario->release($c['order_id']))
    ->step('enviar',
        fn (SagaContext $c) => $envios->create($c['order_id']))   // if this fails…
    ->run();

// …the inventory is released and the charge is refunded, automatically.
$resultado->isCompleted();   // false
$resultado->status;          // SagaStatus::Compensated
```

Completes webrek's **resilience quartet**: input
([idempotency](https://github.com/webrek/laravel-idempotency)) · output
([outbox](https://github.com/webrek/laravel-outbox)) · dependencies
([circuit-breaker](https://github.com/webrek/laravel-circuit-breaker)) · and
**coordination** (this one).

## Installation

```bash
composer require webrek/saga
```

On Laravel, the service provider is auto-discovered. Publish the journal
migration:

```bash
php artisan vendor:publish --tag=saga-migrations
php artisan migrate
php artisan vendor:publish --tag=saga-config   # optional
```

## How it runs

Steps execute **in order**. A `SagaContext` (a bag of data) is passed to each
step: what one step writes, the next — and the compensations — read.

If a step throws an exception, the already completed steps are **compensated in
reverse order** and the saga ends with one of three statuses:

| Status | Meaning |
| --- | --- |
| `Completed` | All steps ran successfully. |
| `Compensated` | A step failed and everything before it was undone cleanly. |
| `CompensationFailed` | A step failed **and** a compensation did too — left half-done, requires manual intervention. |

The result never swallows the original exception (`$resultado->failure`), and the
`CompensationFailed` statuses are exactly the ones worth watching (`$resultado->needsAttention()`).

## The journal (Laravel)

Every run is recorded in the `sagas` table: name, status, completed steps,
context, the step that failed and compensation errors. It's your audit trail and,
above all, the way to find the sagas whose compensation failed. Each run also
dispatches an event (`SagaCompleted`, `SagaCompensated`,
`SagaCompensationFailed`).

Disable it with `'journal' => false` in the configuration.

If journaling or event dispatch throws, `run()` throws
`Webrek\Saga\Exceptions\SagaFinalizationException`. Its `result` contains the
completed business outcome, original step failure and compensation errors;
`stage` is `journal` or `event`, and `getPrevious()` contains the finalization
error. A journal failure prevents the event from being dispatched. An event
failure leaves the already-written journal intact. No step or compensation is
rerun because finalization failed. Inspect `result` and repair the journal or
notification separately; blindly retrying the whole saga can duplicate work.

## Without Laravel

```php
use Webrek\Saga\{Saga, SagaRunner, SagaContext};

$saga = new Saga(new SagaRunner);   // no events, no journal
$resultado = $saga->for('checkout', ['order_id' => 42])
    ->step('cobrar', $accion, compensate: $compensacion)
    ->run();
```

For your own events or persistence, implement `Webrek\Saga\Contracts\EventDispatcher`
and `Webrek\Saga\Contracts\SagaStore` and pass them to the `SagaRunner`.

## Scope

This is a **synchronous, in-process orchestration** saga: it runs inside your
request or your job. It's not a two-phase commit, and it doesn't retry steps on
its own — if you need retries, combine it with Laravel's queue or with
[webrek/laravel-circuit-breaker](https://github.com/webrek/laravel-circuit-breaker)
inside a step. Compensations must be idempotent.

## Testing

```bash
composer test
```

The core suite (`tests/Unit`) runs without a framework; the Laravel suite
(`tests/Feature`) exercises the Eloquent journal.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `make check` before opening a pull
request.

## Security

Report vulnerabilities through the
[security advisory form](https://github.com/webrek/saga/security/advisories/new),
not as public issues. See [SECURITY.md](SECURITY.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).
