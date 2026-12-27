<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Lunch\BuildLunchWeek;
use App\Actions\Lunch\SaveLunchSubscription;
use App\Actions\Lunch\SelectLunch;
use App\Http\Controllers\Controller;
use App\Http\Requests\SelectLunchRequest;
use App\Http\Requests\StoreLunchSubscriptionRequest;
use App\Models\Customer;
use App\Models\LunchCompany;
use App\Models\LunchSubscription;
use App\Support\LunchCalendar;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LunchSubscriptionController extends Controller
{
    public function index(BuildLunchWeek $week): Response
    {
        $customer = $this->customer();
        $subscription = $customer->lunchSubscription;

        $companies = LunchCompany::query()
            ->active()
            ->where(fn ($query) => $query
                ->where('manager_phone', $customer->phone)
                ->orWhereHas('members', fn ($members) => $members->whereBelongsTo($customer)))
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('account/lunch', [
            'subscription' => $subscription ? [
                ...$subscription->only([
                    'slot', 'portions', 'street', 'apartment',
                    'entrance', 'floor', 'intercom', 'instructions',
                ]),
                'weekdays' => array_map('intval', $subscription->weekdays),
                'slot_label' => LunchCalendar::slotLabel($subscription->slot),
                'is_paused' => $subscription->paused_at !== null,
            ] : null,
            'week' => $subscription ? $week->handle($subscription) : [],
            'companies' => $companies,
            'default_address' => $customer->addresses()->orderByDesc('is_default')->latest('id')->first([
                'street', 'apartment', 'entrance', 'floor', 'intercom', 'instructions',
            ]),
            'weekday_options' => config('lunch.weekdays'),
            'slot_options' => config('lunch.slots'),
            'cutoff' => config('lunch.cutoff'),
        ]);
    }

    public function store(StoreLunchSubscriptionRequest $request, SaveLunchSubscription $action): RedirectResponse
    {
        $action->handle($this->customer(), $request->validated());

        return redirect()->route('account.lunch.index')->with('status', 'Подписка на обеды сохранена.');
    }

    public function togglePause(): RedirectResponse
    {
        $subscription = $this->subscription();
        $isPausing = $subscription->paused_at === null;

        $subscription->update(['paused_at' => $isPausing ? now() : null]);

        return redirect()->route('account.lunch.index')
            ->with('status', $isPausing ? 'Обеды на паузе.' : 'Обеды снова приезжают.');
    }

    public function destroy(): RedirectResponse
    {
        $this->subscription()->delete();

        return redirect()->route('account.lunch.index')->with('status', 'Подписка на обеды отменена.');
    }

    public function select(SelectLunchRequest $request, SelectLunch $action, string $date): RedirectResponse
    {
        $action->handle(
            $this->subscription(),
            $date,
            $request->comboId(),
            $request->boolean('is_skipped'),
        );

        return redirect()->route('account.lunch.index');
    }

    protected function customer(): Customer
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        return $customer;
    }

    protected function subscription(): LunchSubscription
    {
        return $this->customer()->lunchSubscription()->firstOrFail();
    }
}
