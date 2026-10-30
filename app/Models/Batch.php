<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['egg_weight_grams' => 'decimal:3', 'started_on' => 'immutable_date', 'estimated_harvest_on' => 'immutable_date', 'completed_at' => 'immutable_datetime', 'archived_at' => 'immutable_datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
        return $this->hasMany(Task::class);
    }
}
