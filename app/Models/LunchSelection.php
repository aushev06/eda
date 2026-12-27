<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * What a subscriber or a company employee gets on one date. Once the day is
 * closed the row points at the order created from it.
 */
class LunchSelection extends Model
{
    protected $fillable = [
        'date',
        'lunch_combo_id',
        'is_skipped',
        'order_id',
    ];

    protected $attributes = [
        'is_skipped' => false,
    ];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'is_skipped' => 'boolean',
        ];
    }

    public function selectable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function combo(): BelongsTo
    {
        return $this->belongsTo(LunchCombo::class, 'lunch_combo_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
