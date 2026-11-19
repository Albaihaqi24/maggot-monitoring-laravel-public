<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isActive(): bool
    {
        return static::query()->whereKey($this->id)->where('status', 'active')->exists();
    }

    public function isOwner(): bool
    {
        return static::query()->whereKey($this->id)->where('status', 'active')->where('role', 'owner')->exists();
    }

    public function isOperator(): bool
    {
        return static::query()->whereKey($this->id)->where('status', 'active')->where('role', 'operator')->exists();
    }

    public function wasteIntakeLogs(): HasMany
    {
        return $this->hasMany(WasteIntakeLog::class);
    }

    public function feedingLogs(): HasMany
    {
        return $this->hasMany(FeedingLog::class);
    }

    public function biomassLogs(): HasMany
    {
        return $this->hasMany(BiomassLog::class);
    }

    public function harvestLogs(): HasMany
    {
        return $this->hasMany(HarvestLog::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(IssueReport::class);
    }
}
