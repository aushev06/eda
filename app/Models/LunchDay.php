<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Marks a date whose lunches have already been turned into orders.
 */
class LunchDay extends Model
{
    protected $fillable = ['date', 'closed_at'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'closed_at' => 'datetime',
        ];
    }

    public static function isClosed(CarbonImmutable $date): bool
    {
        return static::query()->where('date', $date->toDateString())->exists();
    }
}
