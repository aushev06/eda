<?php

namespace App\Models\Concerns;

use App\Models\LunchSelection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasLunchSelections
{
    public function selections(): MorphMany
    {
        return $this->morphMany(LunchSelection::class, 'selectable');
    }

    public function selectionFor(CarbonImmutable $date): ?LunchSelection
    {
        return $this->selections->first(
            fn (LunchSelection $selection) => $selection->date->toDateString() === $date->toDateString(),
        );
    }
}
