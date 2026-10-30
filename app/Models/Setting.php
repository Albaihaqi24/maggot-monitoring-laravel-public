<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    public $incrementing = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['maggot_price' => 'decimal:2', 'kasgot_price' => 'decimal:2'];
    }

    public static function current(): static
    {
        return static::query()->findOrFail(1);
    }
}
