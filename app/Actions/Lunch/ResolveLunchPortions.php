<?php

namespace App\Actions\Lunch;

use App\Models\LunchCombo;
use App\Models\LunchCompanyMember;
use App\Models\LunchSelection;
use App\Models\LunchSubscription;
use App\Support\LunchPortion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ResolveLunchPortions
{
    /**
     * Everyone who gets a lunch on the date as things stand now. Subscribers
     * who chose nothing get the first combo of the day; company employees who
     * chose nothing get no lunch, since each of them pays for their own.
     *
     * @return Collection<int, LunchPortion>
     */
    public function handle(CarbonImmutable $date): Collection
    {
        $combos = $this->combosFor($date);

        if ($combos->isEmpty()) {
            return collect();
        }

        $withSelection = [
            'customer',
            'selections' => fn ($query) => $query->where('date', $date->toDateString()),
        ];

        $subscribers = LunchSubscription::query()
            ->whereNull('paused_at')
            ->with($withSelection)
            ->get()
            ->map(fn (LunchSubscription $subscription) => $this->forSubscription($subscription, $date, $combos));

        $employees = LunchCompanyMember::query()
            ->whereHas('company', fn ($query) => $query->active())
            ->with([...$withSelection, 'company'])
            ->get()
            ->map(fn (LunchCompanyMember $member) => $this->forMember($member, $date, $combos));

        return $subscribers->toBase()
            ->concat($employees)
            ->filter()
            ->sortBy(fn (LunchPortion $portion) => $portion->slot)
            ->values();
    }

    /**
     * @return Collection<int, LunchCombo>
     */
    public function combosFor(CarbonImmutable $date): Collection
    {
        return LunchCombo::query()
            ->active()
            ->where('weekday', $date->dayOfWeekIso)
            ->ordered()
            ->with('products')
            ->get()
            ->keyBy('id');
    }

    /**
     * The combo that will be delivered: the explicit choice while it is still
     * on the menu, otherwise the first available one for subscribers.
     *
     * @param  Collection<int, LunchCombo>  $combos
     */
    public function comboFor(
        LunchSubscription|LunchCompanyMember $recipient,
        ?LunchSelection $selection,
        Collection $combos,
    ): ?LunchCombo {
        $chosen = $combos->get($selection?->lunch_combo_id);

        if ($chosen !== null || $recipient instanceof LunchCompanyMember) {
            return $chosen;
        }

        return $combos->first(fn (LunchCombo $combo) => $combo->isInStock());
    }

    /**
     * @param  Collection<int, LunchCombo>  $combos
     */
    protected function forSubscription(LunchSubscription $subscription, CarbonImmutable $date, Collection $combos): ?LunchPortion
    {
        $selection = $subscription->selectionFor($date);

        if (! $subscription->deliversOn($date) || $selection?->is_skipped) {
            return null;
        }

        $combo = $this->comboFor($subscription, $selection, $combos);

        return $combo ? new LunchPortion(
            recipient: $subscription,
            customer: $subscription->customer,
            combo: $combo,
            quantity: $subscription->portions,
            slot: $subscription->slot,
            address: [
                'delivery_street' => $subscription->street,
                'delivery_apartment' => $subscription->apartment,
                'delivery_entrance' => $subscription->entrance,
                'delivery_floor' => $subscription->floor,
                'delivery_intercom' => $subscription->intercom,
                'delivery_instructions' => $subscription->instructions,
            ],
        ) : null;
    }

    /**
     * @param  Collection<int, LunchCombo>  $combos
     */
    protected function forMember(LunchCompanyMember $member, CarbonImmutable $date, Collection $combos): ?LunchPortion
    {
        $selection = $member->selectionFor($date);

        if (! $member->company->deliversOn($date) || $selection?->is_skipped) {
            return null;
        }

        $combo = $this->comboFor($member, $selection, $combos);

        return $combo ? new LunchPortion(
            recipient: $member,
            customer: $member->customer,
            combo: $combo,
            quantity: 1,
            slot: $member->company->slot,
            address: [
                'delivery_street' => $member->company->address,
                'delivery_instructions' => $member->company->instructions,
            ],
            company: $member->company,
        ) : null;
    }
}
