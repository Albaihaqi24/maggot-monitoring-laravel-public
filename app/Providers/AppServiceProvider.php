<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureOperator;
use App\Http\Middleware\EnsureOwner;
use App\Models\Batch;
use App\Models\User;
use App\Policies\BatchPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Batch::class, BatchPolicy::class);
        Gate::define('access-workspace', fn (User $user): bool => $user->isOwner() || $user->isOperator());
        Gate::define('operate', fn (User $user): bool => $user->isOperator());
        Gate::define('operator', fn (User $user): bool => $user->isOperator());
        Gate::define('manage', fn (User $user): bool => $user->isOwner());
        Livewire::addPersistentMiddleware([EnsureActive::class, EnsureOwner::class, EnsureOperator::class]);
        RateLimiter::for('password-email', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->ip()));
    }
}
