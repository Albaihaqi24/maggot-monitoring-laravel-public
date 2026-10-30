<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Audit ditulis server dalam transaksi yang sama. */
class AuditService
{
    public function record(?User $actor, string $action, Model $entity, array $metadata = []): ActivityLog
    {
        return ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'action' => $action, 'entity_type' => $entity->getTable(), 'entity_id' => $entity->getKey(),
            'metadata' => $metadata, 'created_at' => now(),
        ]);
    }
}
