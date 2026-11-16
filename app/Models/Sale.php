<?php

namespace App\Models;

use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity_kg' => 'decimal:3', 'unit_price' => 'decimal:2', 'total' => 'decimal:2', 'occurred_at' => 'immutable_datetime'];
    }

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(HarvestLog::class, 'harvest_log_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function reference(): string
    {
        return 'PJ-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
