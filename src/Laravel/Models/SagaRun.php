<?php

namespace Webrek\Saga\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property string $status
 * @property list<string> $completed_steps
 * @property array<string, mixed> $context
 * @property string|null $failed_step
 * @property string|null $error
 * @property list<string>|null $compensation_errors
 */
class SagaRun extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'completed_steps' => 'array',
        'context' => 'array',
        'compensation_errors' => 'array',
    ];

    public function getTable(): string
    {
        return $this->table ?? config('saga.table', 'sagas');
    }

    public function getConnectionName(): ?string
    {
        return $this->connection ?? config('saga.connection');
    }
}
