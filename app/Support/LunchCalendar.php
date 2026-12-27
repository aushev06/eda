<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Dates and deadlines of the lunch service, in the timezone of the cafe.
 */
class LunchCalendar
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('lunch.timezone'));
    }

    public static function today(): CarbonImmutable
    {
        return static::now()->startOfDay();
    }

    /**
     * Weekdays of the coming seven days, today included.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public static function upcomingDays(): Collection
    {
        return collect(range(0, 6))
            ->map(fn (int $offset) => static::today()->addDays($offset))
            ->filter(fn (CarbonImmutable $date) => array_key_exists($date->dayOfWeekIso, config('lunch.weekdays')))
            ->values();
    }

    public static function parse(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, config('lunch.timezone'))->startOfDay();
    }

    public static function isLocked(CarbonImmutable $date): bool
    {
        return static::now()->gte($date->setTimeFromTimeString(config('lunch.cutoff')));
    }

    /**
     * Moment of delivery in the application timezone, ready to be stored.
     */
    public static function deliveryAt(CarbonImmutable $date, string $slot): CarbonImmutable
    {
        return $date->setTimeFromTimeString($slot)->setTimezone(config('app.timezone'));
    }

    public static function slotLabel(string $slot): string
    {
        return config('lunch.slots')[$slot] ?? $slot;
    }

    public static function dayLabel(CarbonImmutable $date): string
    {
        return config('lunch.weekdays')[$date->dayOfWeekIso] ?? '';
    }
}
