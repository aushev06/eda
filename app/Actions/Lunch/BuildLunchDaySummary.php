<?php

namespace App\Actions\Lunch;

use App\Enums\OrderStatus;
use App\Models\LunchCompanyMember;
use App\Models\LunchDay;
use App\Models\LunchSelection;
use App\Support\LunchCalendar;
use App\Support\LunchPortion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildLunchDaySummary
{
    public function __construct(
        protected ResolveLunchPortions $resolvePortions,
    ) {}

    /**
     * What to cook and where to take it. Before the day is closed this is a
     * forecast from the current choices, afterwards it reads the real orders.
     *
     * @return array{is_closed: bool, portions: int, total: float, dishes: array<string, int>, stops: array<int, array<string, mixed>>}
     */
    public function handle(CarbonImmutable $date): array
    {
        $isClosed = LunchDay::isClosed($date);
        $rows = $isClosed ? $this->fromOrders($date) : $this->fromPortions($date);

        $dishes = [];
        foreach ($rows as $row) {
            foreach ($row['dishes'] as $name) {
                $dishes[$name] = ($dishes[$name] ?? 0) + $row['quantity'];
            }
        }
        arsort($dishes);

        return [
            'is_closed' => $isClosed,
            'portions' => $rows->sum('quantity'),
            'total' => (float) $rows->sum('total'),
            'dishes' => $dishes,
            'stops' => $rows
                ->sortBy('slot')
                ->groupBy('stop')
                ->map(fn (Collection $people) => [
                    'slot' => LunchCalendar::slotLabel($people->first()['slot']),
                    'place' => $people->first()['place'],
                    'company' => $people->first()['company'],
                    'portions' => $people->sum('quantity'),
                    'total' => (float) $people->sum('total'),
                    'people' => $people->values()->all(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function fromPortions(CarbonImmutable $date): Collection
    {
        return $this->resolvePortions->handle($date)->map(fn (LunchPortion $portion) => [
            'stop' => $this->stopKey($portion->recipient),
            'slot' => $portion->slot,
            'place' => $this->place($portion->address),
            'company' => $portion->company?->name,
            'name' => $portion->customer->name,
            'phone' => $portion->customer->phone,
            'combo' => $portion->combo->name,
            'dishes' => $portion->combo->products->pluck('name')->all(),
            'quantity' => $portion->quantity,
            'total' => (float) $portion->combo->price * $portion->quantity,
            'order_number' => null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function fromOrders(CarbonImmutable $date): Collection
    {
        return LunchSelection::query()
            ->where('date', $date->toDateString())
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled))
            ->with(['order.items', 'combo', 'selectable' => fn ($morph) => $morph->morphWith([
                LunchCompanyMember::class => ['company'],
            ])])
            ->get()
            ->map(fn (LunchSelection $selection) => [
                'stop' => $this->stopKey($selection->selectable),
                'slot' => $selection->order->scheduled_for->setTimezone(config('lunch.timezone'))->format('H:i'),
                'place' => $this->place($selection->order->only([
                    'delivery_street', 'delivery_apartment', 'delivery_entrance',
                    'delivery_floor', 'delivery_intercom', 'delivery_instructions',
                ])),
                'company' => $selection->selectable instanceof LunchCompanyMember ? $selection->selectable->company->name : null,
                'name' => $selection->order->customer_name,
                'phone' => $selection->order->customer_phone,
                'combo' => $selection->combo?->name ?? $selection->order->items->pluck('product_name')->join(' + '),
                'dishes' => $selection->order->items->pluck('product_name')->all(),
                'quantity' => (int) $selection->order->items->max('quantity'),
                'total' => (float) $selection->order->total,
                'order_number' => $selection->order->number,
            ])
            ->toBase();
    }

    protected function stopKey(mixed $recipient): string
    {
        return $recipient instanceof LunchCompanyMember
            ? 'company-'.$recipient->lunch_company_id
            : 'subscription-'.$recipient->getKey();
    }

    /**
     * @param  array<string, string|null>  $address
     */
    protected function place(array $address): string
    {
        $labels = [
            'delivery_street' => '',
            'delivery_apartment' => 'кв./офис ',
            'delivery_entrance' => 'подъезд ',
            'delivery_floor' => 'этаж ',
            'delivery_intercom' => 'домофон ',
            'delivery_instructions' => '',
        ];

        return collect($labels)
            ->map(fn (string $label, string $field) => filled($address[$field] ?? null) ? $label.$address[$field] : null)
            ->filter()
            ->join(', ');
    }
}
