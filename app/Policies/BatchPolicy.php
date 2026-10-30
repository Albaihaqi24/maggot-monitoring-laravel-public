<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Batch $batch): bool
    {
        return $user->isOwner() && $batch->archived_at === null;
    }
}
