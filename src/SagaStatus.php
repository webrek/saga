<?php

namespace Webrek\Saga;

/**
 * The terminal state of a saga run.
 */
enum SagaStatus: string
{
    /** Every step ran successfully. */
    case Completed = 'completed';

    /** A step failed and every prior step was compensated cleanly. */
    case Compensated = 'compensated';

    /** A step failed and at least one compensation also failed — needs manual intervention. */
    case CompensationFailed = 'compensation_failed';

    public function isSuccessful(): bool
    {
        return $this === self::Completed;
    }

    public function needsAttention(): bool
    {
        return $this === self::CompensationFailed;
    }
}
