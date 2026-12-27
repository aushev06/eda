<?php

namespace App\Actions\Lunch;

use App\Models\LunchCombo;
use App\Models\LunchCompanyMember;
use App\Models\LunchDay;
use App\Models\LunchSubscription;
use App\Support\LunchCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildLunchWeek
{
    public function __construct(
        protected ResolveLunchPortions $resolvePortions,
    ) {}

    /**
     * The coming days as the customer sees them. States: "off" (no delivery on
     * that day), "paused", "skipped", "open" (can still be changed), "cooking"
     * (past the cut-off, lunch is coming) and "none" (past the cut-off, no lunch).
     *
     * @return array<int, array<string, mixed>>
     */
    public function handle(LunchSubscription|LunchCompanyMember $recipient): array
    {
        $recipient->load(['selections' => fn ($query) => $query
            ->where('date', '>=', LunchCalendar::today()->toDateString())
            ->with(['combo', 'order'])]);

        return LunchCalendar::upcomingDays()
            ->map(fn (CarbonImmutable $date) => $this->day($recipient, $date))
            ->all();
    }

    /**
     * The menu of the coming days for people who have not subscribed yet.
     *
     * @return array<int, array<string, mixed>>
     */
    public function menu(): array
    {
        return LunchCalendar::upcomingDays()
            ->map(fn (CarbonImmutable $date) => [
                ...$this->heading($date),
                'options' => $this->options($this->resolvePortions->combosFor($date)),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function day(LunchSubscription|LunchCompanyMember $recipient, CarbonImmutable $date): array
    {
        $combos = $this->resolvePortions->combosFor($date);
        $selection = $recipient->selectionFor($date);
        $order = $selection?->order;
        $combo = $order ? $selection->combo : $this->resolvePortions->comboFor($recipient, $selection, $combos);

        $delivers = $recipient instanceof LunchSubscription
            ? $recipient->deliversOn($date)
            : $recipient->company->is_active && $recipient->company->deliversOn($date);
        $isPaused = $recipient instanceof LunchSubscription && $recipient->paused_at !== null;
        $isExpected = $delivers && ! $isPaused && ! $selection?->is_skipped && $combo !== null;

        $state = match (true) {
            $order !== null => $order->cancelled_at ? 'none' : 'cooking',
            LunchCalendar::isLocked($date) => $isExpected && ! LunchDay::isClosed($date) ? 'cooking' : 'none',
            ! $delivers => 'off',
            $isPaused => 'paused',
            (bool) $selection?->is_skipped => 'skipped',
            default => 'open',
        };

        return [
            ...$this->heading($date),
            'state' => $state,
            'selected_id' => $combo?->id,
            'selected_name' => $combo?->name,
            'options' => $state === 'open' ? $this->options($combos) : [],
        ];
    }

    /**
     * @return array{date: string, label: string, is_today: bool}
     */
    protected function heading(CarbonImmutable $date): array
    {
        return [
            'date' => $date->toDateString(),
            'label' => LunchCalendar::dayLabel($date),
            'is_today' => $date->equalTo(LunchCalendar::today()),
        ];
    }

    /**
     * @param  Collection<int, LunchCombo>  $combos
     * @return array<int, array<string, mixed>>
     */
    protected function options(Collection $combos): array
    {
        return $combos
            ->map(fn (LunchCombo $combo) => [
                'id' => $combo->id,
                'name' => $combo->name,
                'price' => (float) $combo->price,
                'image_urls' => $combo->products->pluck('image_url')->filter()->values()->all(),
                'in_stock' => $combo->isInStock(),
            ])
            ->values()
            ->all();
    }
}
