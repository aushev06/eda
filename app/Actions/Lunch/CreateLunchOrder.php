<?php

namespace App\Actions\Lunch;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\LunchCombo;
use App\Models\LunchSelection;
use App\Models\Order;
use App\Support\LunchCalendar;
use App\Support\LunchPortion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CreateLunchOrder
{
    public function __construct(
        protected TransitionOrderStatus $transition,
    ) {}

    /**
     * Turn one portion into a regular cash order, already accepted so that it
     * shows up on the kitchen screen by itself. Safe to call again: a date
     * that already has an order is left alone.
     */
    public function handle(LunchPortion $portion, CarbonImmutable $date): ?Order
    {
        return DB::transaction(function () use ($portion, $date) {
            /** @var LunchSelection $selection */
            $selection = $portion->recipient->selections()
                ->lockForUpdate()
                ->firstOrNew(['date' => $date->toDateString()]);

            if ($selection->order_id !== null) {
                return null;
            }

            $total = (float) $portion->combo->price * $portion->quantity;

            $order = Order::create([
                'number' => Order::generateNumber(),
                'source' => OrderSource::Site,
                'customer_id' => $portion->customer->id,
                'status' => OrderStatus::New,
                'delivery_type' => DeliveryType::Delivery,
                'payment_method' => PaymentMethod::Cash,
                'payment_status' => PaymentStatus::Pending,
                'customer_name' => $portion->customer->name,
                'customer_phone' => $portion->customer->phone,
                'subtotal' => $total,
                'modifiers_total' => 0,
                'delivery_fee' => 0,
                'discount_total' => 0,
                'total' => $total,
                'customer_comment' => $this->comment($portion),
                'scheduled_for' => LunchCalendar::deliveryAt($date, $portion->slot),
                ...$portion->address,
            ]);

            foreach ($this->unitPrices($portion->combo) as $index => $unitPrice) {
                $product = $portion->combo->products[$index];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $portion->quantity,
                    'unit_price' => $unitPrice,
                    'modifiers_total' => 0,
                    'line_total' => $unitPrice * $portion->quantity,
                ]);
            }

            $order->statusEvents()->create([
                'from_status' => null,
                'to_status' => OrderStatus::New,
                'created_at' => now(),
            ]);

            $this->transition->handle($order, OrderStatus::Accepted);

            $selection->fill([
                'lunch_combo_id' => $portion->combo->id,
                'order_id' => $order->id,
            ])->save();

            return $order;
        });
    }

    protected function comment(LunchPortion $portion): string
    {
        return $portion->company
            ? "Обед: {$portion->company->name}, {$portion->customer->name}"
            : 'Обед по подписке';
    }

    /**
     * Spread the combo price over its dishes in proportion to their menu
     * prices, in kopecks, so that the lines always add up to the combo price.
     *
     * @return list<float>
     */
    protected function unitPrices(LunchCombo $combo): array
    {
        $left = (int) round((float) $combo->price * 100);
        $weights = $combo->products->map(fn ($product) => (float) $product->price)->all();

        if (array_sum($weights) <= 0) {
            $weights = array_fill(0, count($weights), 1.0);
        }

        $weightLeft = array_sum($weights);
        $prices = [];

        foreach ($weights as $index => $weight) {
            $isLast = $index === array_key_last($weights);
            $share = $isLast || $weightLeft <= 0 ? $left : (int) round($left * $weight / $weightLeft);

            $prices[] = $share / 100;
            $left -= $share;
            $weightLeft -= $weight;
        }

        return $prices;
    }
}
