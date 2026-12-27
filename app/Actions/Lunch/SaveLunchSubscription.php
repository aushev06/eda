<?php

namespace App\Actions\Lunch;

use App\Models\Customer;
use App\Models\LunchSubscription;
use App\Support\LunchCalendar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveLunchSubscription
{
    /**
     * Create the customer's subscription, update it, or bring back a cancelled
     * one. After the cut-off a new subscription starts from the next day.
     * The name goes to the customer profile, since it is written on the orders.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Customer $customer, array $data): LunchSubscription
    {
        return DB::transaction(function () use ($customer, $data) {
            $subscription = LunchSubscription::withTrashed()->firstOrNew(['customer_id' => $customer->id]);

            if (! $subscription->exists || $subscription->trashed()) {
                $today = LunchCalendar::today();
                $startsOn = LunchCalendar::isLocked($today) ? $today->addDay() : $today;

                $subscription->selections()
                    ->whereNull('order_id')
                    ->where('date', '>=', $startsOn->toDateString())
                    ->delete();

                $subscription->starts_on = $startsOn->toDateString();
                $subscription->paused_at = null;
                $subscription->deleted_at = null;
            }

            $customer->update(['name' => $data['name']]);
            $subscription->fill(Arr::except($data, 'name'))->save();

            return $subscription;
        });
    }
}
