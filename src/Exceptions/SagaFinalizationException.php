<?php

namespace Webrek\Saga\Exceptions;

use RuntimeException;
use Throwable;
use Webrek\Saga\SagaResult;

/**
 * The business steps have already finished. Inspect the result before retrying
 * any operation: a failed journal or listener does not undo completed work.
 */
final class SagaFinalizationException extends RuntimeException
{
    public function __construct(
        public readonly SagaResult $result,
        public readonly string $stage,
        Throwable $cause,
    ) {
        parent::__construct("Saga [{$result->name}] {$stage} failed after [{$result->status->value}].", 0, $cause);
    }
}
