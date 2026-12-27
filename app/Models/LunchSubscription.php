<?php

namespace App\Models;

use App\Models\Concerns\HasLunchSelections;
use Carbon\CarbonImmutable;
use Database\Factories\LunchSubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LunchSubscription extends Model
{
    /** @use HasFactory<LunchSubscriptionFactory> */
    use HasFactory, HasLunchSelections, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'weekdays',
        'slot',
        'portions',
        'street',
        'apartment',
        'entrance',
        'floor',
        'intercom',
        'instructions',
        'starts_on',
        'paused_at',
    ];

    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'portions' => 'integer',
            'starts_on' => 'immutable_date',
            'paused_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function deliversOn(CarbonImmutable $date): bool
    {
        return in_array($date->dayOfWeekIso, array_map('intval', $this->weekdays), true)
            && $this->starts_on->toDateString() <= $date->toDateString();
    }
}
