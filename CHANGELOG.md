# Changelog

Todos los cambios relevantes de `webrek/saga` se documentan aquí. El formato
sigue [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), y el proyecto se
adhiere a [Versionado Semántico](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- Preserve `SagaResult` and the finalization cause in a typed
  `SagaFinalizationException` when the journal or an event listener fails.
- Cover completed, compensated and failed-compensation outcomes without rerunning
  business steps after a finalization error.

## [1.0.0] - 2026-06-29

### Added

- Núcleo independiente de framework: `Saga` (builder fluido), `SagaRunner`
  (ejecuta los pasos y compensa en orden inverso al fallar), `SagaContext`
  (datos compartidos entre pasos), `Step`, el *enum* `SagaStatus`
  (completed / compensated / compensation_failed) y `SagaResult`.
- Compensación automática: si un paso lanza una excepción, los pasos completados
  se deshacen en orden inverso; si una compensación también falla, la saga queda
  en `CompensationFailed`.
- Eventos `SagaCompleted`, `SagaCompensated`, `SagaCompensationFailed` y una
  bitácora vía la interfaz `SagaStore`.
- Puente opcional para Laravel: *service provider*, *facade* `Saga`, bitácora en
  Eloquent (tabla `sagas`) y configuración/migración publicables. Compatible con
  Laravel 12 y 13 en PHP 8.2+.

[Unreleased]: https://github.com/webrek/saga/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/webrek/saga/releases/tag/v1.0.0
