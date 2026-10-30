<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class OperationRules
{
    /** @return array<string,mixed> */
    public static function for(string $kind): array
    {
        $common = ['occurred_at' => ['required', 'date_format:Y-m-d\TH:i']];

        return array_merge($common, match ($kind) {
            'waste' => ['type' => ['required', 'string', 'max:80'], 'weight_kg' => self::weight(true)],
            'feeding' => ['batch_id' => ['required', 'integer', 'exists:batches,id'], 'waste_intake_log_id' => ['required', 'integer', 'exists:waste_intake_logs,id'], 'task_id' => ['nullable', 'integer', 'exists:tasks,id'], 'weight_kg' => self::weight(true)],
            'biomass' => ['batch_id' => ['required', 'integer', 'exists:batches,id'], 'weight_kg' => self::weight()],
            'harvest' => ['batch_id' => ['required', 'integer', 'exists:batches,id'], 'task_id' => ['nullable', 'integer', 'exists:tasks,id'], 'maggot_kg' => self::weight(), 'kasgot_kg' => self::weight(), 'final_harvest' => ['required', 'boolean']],
            'issue' => ['batch_id' => ['nullable', 'integer', 'exists:batches,id'], 'severity' => ['required', Rule::in(['low', 'medium', 'high'])], 'description' => ['required', 'string', 'max:2000']],
            default => throw ValidationException::withMessages(['kind' => 'Jenis pencatatan tidak dikenal.']),
        });
    }

    private static function weight(bool $positive = false): array
    {
        return ['required', 'numeric', 'decimal:0,3', 'min:'.($positive ? '0.001' : '0'), 'max:1000000'];
    }
}
