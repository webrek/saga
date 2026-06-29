<?php

namespace Webrek\Saga\Tests\Support;

use Webrek\Saga\Contracts\SagaStore;
use Webrek\Saga\SagaRecord;

final class ArraySagaStore implements SagaStore
{
    /** @var list<SagaRecord> */
    public array $records = [];

    public function record(SagaRecord $record): void
    {
        $this->records[] = $record;
    }

    public function last(): ?SagaRecord
    {
        return $this->records[array_key_last($this->records)] ?? null;
    }
}
