<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Lunch\BuildLunchWeek;
use App\Actions\Lunch\ResolveLunchPortions;
use App\Actions\Lunch\SelectLunch;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinLunchCompanyRequest;
use App\Http\Requests\SelectLunchRequest;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\LunchCompany;
use App\Models\LunchCompanyMember;
use App\Support\LunchCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LunchCompanyController extends Controller
{
    public function show(LunchCompany $company, BuildLunchWeek $week, ResolveLunchPortions $portions): Response
    {
        $customer = $this->customer();
        $member = $company->members()->whereBelongsTo($customer)->first();
        $isManager = $company->isManagedBy($customer);

        abort_unless($company->is_active && ($member || $isManager), 403);

        $member?->setRelation('company', $company);

        return Inertia::render('account/lunch-company', [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'address' => $company->address,
                'slot' => LunchCalendar::slotLabel($company->slot),
                'invite_url' => $isManager ? $company->inviteUrl() : null,
            ],
            'week' => $member ? $week->handle($member) : [],
            'board' => $isManager ? $this->board($company, $portions) : null,
            'cutoff' => config('lunch.cutoff'),
        ]);
    }

    public function join(JoinLunchCompanyRequest $request, string $token): RedirectResponse
    {
        $company = LunchCompany::query()->active()->where('invite_token', $token)->firstOrFail();
        $customer = $this->customer();

        $customer->update($request->validated());
        $company->members()->firstOrCreate(['customer_id' => $customer->id]);

        return redirect()->route('account.lunch.companies.show', $company);
    }

    public function select(SelectLunchRequest $request, LunchCompany $company, SelectLunch $action, string $date): RedirectResponse
    {
        $member = $company->members()->whereBelongsTo($this->customer())->first();
        abort_unless($member !== null, 403);

        $action->handle(
            $member,
            $date,
            $request->comboId(),
            $request->boolean('is_skipped'),
        );

        return redirect()->route('account.lunch.companies.show', $company);
    }

    public function remind(LunchCompany $company, LunchCompanyMember $member): RedirectResponse
    {
        abort_unless($company->is_active && $company->isManagedBy($this->customer()), 403);

        $date = $this->boardDate($company);
        $back = redirect()->route('account.lunch.companies.show', $company);

        if ($date === null || LunchCalendar::isLocked($date) || $member->reminded_for?->toDateString() === $date->toDateString()) {
            return $back;
        }

        $member->update(['reminded_for' => $date->toDateString()]);

        CustomerNotification::create([
            'customer_id' => $member->customer_id,
            'type' => NotificationType::System,
            'title' => 'Выберите обед',
            'body' => "{$company->name}: ".mb_strtolower(LunchCalendar::dayLabel($date)).', выбор до '.config('lunch.cutoff').'.',
            'action_url' => route('account.lunch.companies.show', $company),
        ]);

        return $back;
    }

    /**
     * Who has already chosen a lunch for the nearest delivery day.
     *
     * @return array<string, mixed>|null
     */
    protected function board(LunchCompany $company, ResolveLunchPortions $portions): ?array
    {
        $date = $this->boardDate($company);

        if ($date === null) {
            return null;
        }

        $combos = $portions->combosFor($date);
        $members = $company->members()
            ->with([
                'customer:id,name,phone',
                'selections' => fn ($query) => $query->where('date', $date->toDateString())->with(['combo', 'order']),
            ])
            ->oldest('id')
            ->get()
            ->map(function (LunchCompanyMember $member) use ($date, $combos, $portions) {
                $selection = $member->selectionFor($date);
                $combo = $selection?->order
                    ? $selection->combo
                    : $portions->comboFor($member, $selection, $combos);

                return [
                    'id' => $member->id,
                    'name' => $member->customer->name,
                    'phone' => $member->customer->phone,
                    'combo' => $combo?->name,
                    'price' => $combo ? (float) $combo->price : null,
                    'is_reminded' => $member->reminded_for?->toDateString() === $date->toDateString(),
                ];
            });

        return [
            'label' => LunchCalendar::dayLabel($date),
            'is_today' => $date->equalTo(LunchCalendar::today()),
            'is_locked' => LunchCalendar::isLocked($date),
            'members' => $members->all(),
        ];
    }

    protected function boardDate(LunchCompany $company): ?CarbonImmutable
    {
        return LunchCalendar::upcomingDays()->first(fn (CarbonImmutable $date) => $company->deliversOn($date));
    }

    protected function customer(): Customer
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        return $customer;
    }
}
