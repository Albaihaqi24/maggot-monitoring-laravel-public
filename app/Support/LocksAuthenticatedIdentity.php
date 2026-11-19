<?php

namespace App\Support;

use App\Exceptions\SessionChangedException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

trait LocksAuthenticatedIdentity
{
    #[Locked]
    public int $contextUserId = 0;

    #[Locked]
    public string $contextRole = '';

    protected function bindAuthenticatedIdentity(): void
    {
        Gate::authorize('access-workspace');
        $user = auth()->user()->fresh();
        $this->contextUserId = (int) $user->id;
        $this->contextRole = $user->role;
    }

    protected function authorizeAuthenticatedIdentity(): void
    {
        Gate::authorize('access-workspace');
        $user = auth()->user()->fresh();
        if (! $user || $this->contextUserId !== (int) $user->id || $this->contextRole !== $user->role) {
            throw new SessionChangedException;
        }
    }

    public function hydrate(): void
    {
        $this->authorizeAuthenticatedIdentity();
    }
}
