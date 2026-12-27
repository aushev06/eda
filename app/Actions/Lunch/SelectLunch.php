<?php

namespace App\Actions\Lunch;

use App\Models\LunchCompanyMember;
use App\Models\LunchSelection;
use App\Models\LunchSubscription;
use App\Support\LunchCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class SelectLunch
{
    public function __construct(
        protected ResolveLunchPortions $resolvePortions,
    ) {}

    /**
     * Remember what a person wants on the date, or that they want nothing.
     */
    public function handle(
        LunchSubscription|LunchCompanyMember $recipient,
        string $day,
        ?int $comboId,
        bool $isSkipped,
    ): LunchSelection {
        $date = LunchCalendar::upcomingDays()->first(fn (CarbonImmutable $date) => $date->toDateString() === $day);

        if ($date === null) {
            $this->fail('На этот день доставки нет.');
        }

        $deliversOn = $recipient instanceof LunchSubscription
            ? $recipient->deliversOn($date)
            : $recipient->company->is_active && $recipient->company->deliversOn($date);

        if (! $deliversOn) {
            $this->fail('На этот день доставки нет.');
        }

        if (LunchCalendar::isLocked($date)) {
            $this->fail('Изменить или отменить обед можно до '.config('lunch.cutoff').'.');
        }

        $selection = $recipient->selections()->firstOrNew(['date' => $date->toDateString()]);

        if ($comboId !== null && $comboId !== $selection->lunch_combo_id) {
            $combo = $this->resolvePortions->combosFor($date)->get($comboId);

            if (! $combo?->isInStock()) {
                $this->fail('Этот комплект сейчас недоступен.');
            }
        }

        $selection->fill([
            'lunch_combo_id' => $comboId,
            'is_skipped' => $isSkipped,
        ])->save();

        return $selection;
    }

    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['lunch' => $message]);
    }
}
