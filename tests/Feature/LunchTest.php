<?php

use App\Actions\Pos\BuildKdsTickets;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Station;
use App\Filament\Pages\LunchDay as LunchDayPage;
use App\Filament\Resources\LunchCombos\Pages\CreateLunchCombo;
use App\Filament\Resources\LunchCombos\Pages\ListLunchCombos;
use App\Filament\Resources\LunchCompanies\Pages\CreateLunchCompany;
use App\Filament\Resources\LunchCompanies\Pages\EditLunchCompany;
use App\Filament\Resources\LunchCompanies\Pages\ListLunchCompanies;
use App\Filament\Resources\LunchSubscriptions\Pages\ListLunchSubscriptions;
use App\Models\Customer;
use App\Models\LunchCombo;
use App\Models\LunchCompany;
use App\Models\LunchCompanyMember;
use App\Models\LunchDay;
use App\Models\LunchSubscription;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const LUNCH_MONDAY = '2026-12-28';
const LUNCH_TUESDAY = '2026-12-29';

function moscowTime(string $time, string $date = LUNCH_MONDAY): void
{
    test()->travelTo(CarbonImmutable::parse("$date $time", 'Europe/Moscow')->utc());
}

beforeEach(function () {
    moscowTime('10:40');

    $this->first = LunchCombo::factory()->create(['name' => 'Суп + плов', 'price' => 350, 'sort_order' => 1]);
    $this->second = LunchCombo::factory()->create(['name' => 'Лагман + салат', 'price' => 333.33, 'sort_order' => 2]);
    $this->tuesday = LunchCombo::factory()->create(['weekday' => 2]);
});

/**
 * @return array<string, mixed>
 */
function lunchForm(array $overrides = []): array
{
    return [
        'name' => 'Анна',
        'weekdays' => [1, 2, 3, 4, 5],
        'slot' => '12:30',
        'portions' => 2,
        'street' => 'ул. Ленина 10',
        'apartment' => '304',
        ...$overrides,
    ];
}

it('shows the menu to guests', function () {
    $this->get('/lunch')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/lunch')
            ->has('menu', 5)
            ->has('menu.0.options', 2)
            ->where('menu.0.date', LUNCH_MONDAY));
});

it('brings a guest back to the lunch page after signing in', function () {
    $customer = Customer::factory()->create();

    $this->get('/account/lunch')->assertRedirect(route('customer.login'));
    $this->post('/account/login/start', ['phone' => $customer->phone]);
    $this->post('/account/login/verify', ['phone' => $customer->phone, 'code' => session('dev_otp')])
        ->assertRedirect(url('/account/lunch'));
});

it('subscribes from today before the cut-off and delivers the first combo by default', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')->put('/account/lunch', lunchForm())->assertSessionHasNoErrors();

    $this->get('/account/lunch')->assertInertia(fn (Assert $page) => $page
        ->component('account/lunch')
        ->has('week', 5)
        ->where('week.0.state', 'open')
        ->where('week.0.selected_id', $this->first->id));

    moscowTime('11:00');
    $this->artisan('lunch:close-day')->assertSuccessful();

    $order = Order::with('items')->sole();

    expect($order->customer_id)->toBe($customer->id)
        ->and($order->customer_name)->toBe('Анна')
        ->and($order->status)->toBe(OrderStatus::Accepted)
        ->and($order->payment_method)->toBe(PaymentMethod::Cash)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and((float) $order->total)->toBe(700.0)
        ->and((float) $order->delivery_fee)->toBe(0.0)
        ->and($order->scheduled_for->toIso8601String())->toBe('2026-12-28T09:30:00+00:00')
        ->and($order->delivery_street)->toBe('ул. Ленина 10')
        ->and($order->items)->toHaveCount(2)
        ->and((float) $order->items->sum('line_total'))->toBe(700.0);

    $this->get('/account/lunch')->assertInertia(fn (Assert $page) => $page->where('week.0.state', 'cooking'));
});

it('starts a subscription made after the cut-off from the next day', function () {
    moscowTime('11:05');
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')->put('/account/lunch', lunchForm());
    $this->artisan('lunch:close-day');

    expect(Order::count())->toBe(0)
        ->and($customer->lunchSubscription->starts_on->toDateString())->toBe(LUNCH_TUESDAY);
});

it('does nothing before the cut-off', function () {
    LunchSubscription::factory()->create();

    moscowTime('10:59');
    $this->artisan('lunch:close-day')->assertSuccessful();

    expect(Order::count())->toBe(0)->and(LunchDay::count())->toBe(0);
});

it('creates the orders of a day only once', function () {
    LunchSubscription::factory()->create();

    moscowTime('11:00');
    $this->artisan('lunch:close-day');
    $this->artisan('lunch:close-day');

    expect(Order::count())->toBe(1);
});

it('keeps the day open and does not duplicate orders when one portion fails', function () {
    LunchSubscription::factory()->count(2)->create();
    $broken = Customer::query()->latest('id')->first();
    $shouldFail = true;
    Order::creating(function (Order $order) use ($broken, &$shouldFail) {
        throw_if($shouldFail && $order->customer_id === $broken->id, new RuntimeException('boom'));
    });

    moscowTime('11:00');
    $this->artisan('lunch:close-day')->assertFailed();
    expect(Order::count())->toBe(1)->and(LunchDay::count())->toBe(0);

    $shouldFail = false;
    $this->artisan('lunch:close-day')->assertSuccessful();
    expect(Order::count())->toBe(2)->and(LunchDay::count())->toBe(1);
});

it('delivers the chosen combo and splits its price over the dishes exactly', function () {
    $subscription = LunchSubscription::factory()->create(['portions' => 3]);

    $this->actingAs($subscription->customer, 'customer')
        ->put('/account/lunch/days/'.LUNCH_MONDAY, ['combo_id' => $this->second->id, 'is_skipped' => false])
        ->assertSessionHasNoErrors();

    moscowTime('11:00');
    $this->artisan('lunch:close-day');

    $order = Order::with('items')->sole();
    expect((float) $order->total)->toBe(999.99)
        ->and(round((float) $order->items->sum('line_total'), 2))->toBe(999.99);
});

it('skips a cancelled day and lets the customer bring it back', function () {
    $subscription = LunchSubscription::factory()->create();
    $this->actingAs($subscription->customer, 'customer');

    $this->put('/account/lunch/days/'.LUNCH_MONDAY, ['combo_id' => null, 'is_skipped' => true]);
    $this->get('/account/lunch')->assertInertia(fn (Assert $page) => $page
        ->where('week.0.state', 'skipped')
        ->where('week.1.state', 'open'));

    moscowTime('11:00');
    $this->artisan('lunch:close-day');
    expect(Order::count())->toBe(0);

    moscowTime('10:00', LUNCH_TUESDAY);
    $this->put('/account/lunch/days/'.LUNCH_TUESDAY, ['combo_id' => null, 'is_skipped' => true]);
    $this->put('/account/lunch/days/'.LUNCH_TUESDAY, ['combo_id' => null, 'is_skipped' => false]);

    moscowTime('11:00', LUNCH_TUESDAY);
    $this->artisan('lunch:close-day');
    expect(Order::count())->toBe(1);
});

it('refuses changes that are too late or make no sense', function (string $time, string $date, string $combo) {
    $subscription = LunchSubscription::factory()->create(['weekdays' => [1, 2]]);
    moscowTime($time);

    $this->actingAs($subscription->customer, 'customer')
        ->put("/account/lunch/days/$date", ['combo_id' => $this->{$combo}->id])
        ->assertSessionHasErrors('lunch');

    expect($subscription->selections()->count())->toBe(0);
})->with([
    'after the cut-off' => ['11:00', LUNCH_MONDAY, 'second'],
    'past date' => ['10:00', '2026-12-25', 'second'],
    'impossible date' => ['10:00', '2026-99-99', 'second'],
    'day without delivery' => ['10:00', '2026-12-30', 'second'],
    'combo of another day' => ['10:00', LUNCH_MONDAY, 'tuesday'],
]);

it('refuses a combo with a dish on the stop list and skips it as the default', function () {
    $subscription = LunchSubscription::factory()->create();
    $this->first->products->first()->update(['in_stop_list' => true]);

    $this->actingAs($subscription->customer, 'customer')
        ->put('/account/lunch/days/'.LUNCH_MONDAY, ['combo_id' => $this->first->id])
        ->assertSessionHasErrors('lunch');

    $this->get('/account/lunch')->assertInertia(fn (Assert $page) => $page
        ->where('week.0.selected_id', $this->second->id));
});

it('does not touch today when paused or cancelled after the day is closed', function () {
    $subscription = LunchSubscription::factory()->create();
    $this->actingAs($subscription->customer, 'customer');

    moscowTime('11:00');
    $this->artisan('lunch:close-day');

    $this->patch('/account/lunch/pause');
    $this->get('/account/lunch')->assertInertia(fn (Assert $page) => $page
        ->where('week.0.state', 'cooking')
        ->where('week.1.state', 'paused'));

    $this->delete('/account/lunch');
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(LunchDayPage::class)
        ->assertSee($subscription->customer->name)
        ->assertSee(Order::sole()->number);
});

it('does not deliver while paused', function () {
    $subscription = LunchSubscription::factory()->create();
    $this->actingAs($subscription->customer, 'customer')->patch('/account/lunch/pause');

    moscowTime('11:00');
    $this->artisan('lunch:close-day');

    expect(Order::count())->toBe(0);
});

it('can subscribe again after cancelling', function () {
    $subscription = LunchSubscription::factory()->create();
    $this->actingAs($subscription->customer, 'customer')->delete('/account/lunch');
    $this->put('/account/lunch', lunchForm())->assertSessionHasNoErrors();

    expect(LunchSubscription::query()->sole()->is($subscription))->toBeTrue()
        ->and($subscription->refresh()->portions)->toBe(2);
});

it('validates the subscription form', function (array $overrides, string $field) {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->put('/account/lunch', lunchForm($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no days' => [['weekdays' => []], 'weekdays'],
    'weekend' => [['weekdays' => [6]], 'weekdays.0'],
    'unknown slot' => [['slot' => '18:00'], 'slot'],
    'no street' => [['street' => ''], 'street'],
    'no portions' => [['portions' => 0], 'portions'],
]);

it('lets an employee join by invitation and charges only those who chose', function () {
    $company = LunchCompany::factory()->create();
    $chooser = Customer::factory()->create();

    $this->get($company->inviteUrl())->assertSuccessful()->assertSessionHas('customer.intended', $company->inviteUrl());

    $this->actingAs($chooser, 'customer')
        ->post('/account/lunch/join/'.$company->invite_token, ['name' => 'Игорь М.'])
        ->assertRedirect(route('account.lunch.companies.show', $company));
    $this->post('/account/lunch/join/'.$company->invite_token, ['name' => 'Игорь М.']);
    $this->post('/account/lunch/join/'.$company->invite_token)->assertSessionHasErrors('name');
    LunchCompanyMember::factory()->for($company, 'company')->create();
    expect($company->members()->count())->toBe(2);

    $this->put("/account/lunch/companies/{$company->id}/days/".LUNCH_MONDAY, ['combo_id' => $this->second->id])
        ->assertSessionHasNoErrors();

    moscowTime('11:00');
    $this->artisan('lunch:close-day');

    $order = Order::sole();
    expect($order->customer_id)->toBe($chooser->id)
        ->and($order->customer_comment)->toContain($company->name, 'Игорь М.')
        ->and($order->delivery_street)->toBe($company->address);
});

it('shows the employee list and the invitation only to the manager', function () {
    $manager = Customer::factory()->create();
    $company = LunchCompany::factory()->create(['manager_phone' => $manager->phone]);
    $member = LunchCompanyMember::factory()->for($company, 'company')->create();
    $url = route('account.lunch.companies.show', $company);

    $this->actingAs($manager, 'customer')->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('company.invite_url', $company->inviteUrl())
        ->has('board.members', 1));

    $this->actingAs($member->customer, 'customer')->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('company.invite_url', null)
        ->where('board', null)
        ->has('week', 5));

    $this->actingAs(Customer::factory()->create(), 'customer')->get($url)->assertForbidden();
});

it('lets only the manager remind an employee, once a day', function () {
    $manager = Customer::factory()->create();
    $company = LunchCompany::factory()->create(['manager_phone' => $manager->phone]);
    $member = LunchCompanyMember::factory()->for($company, 'company')->create();
    $url = "/account/lunch/companies/{$company->id}/members/{$member->id}/remind";

    $this->actingAs($member->customer, 'customer')->post($url)->assertForbidden();
    $this->actingAs($manager, 'customer')->post($url);
    $this->post($url);

    expect($member->customer->notifications()->count())->toBe(1);

    $stranger = LunchCompanyMember::factory()->create();
    $this->post("/account/lunch/companies/{$company->id}/members/{$stranger->id}/remind")->assertNotFound();
});

it('shows lunches on the kitchen screen shortly before delivery', function () {
    LunchSubscription::factory()->create();
    moscowTime('11:00');
    $this->artisan('lunch:close-day');

    $tickets = app(BuildKdsTickets::class);
    expect($tickets->handle(Station::Kitchen))->toBeEmpty();

    moscowTime('11:30');
    expect($tickets->handle(Station::Kitchen))->toHaveCount(1);
});

it('summarises dishes and stops for the cafe before and after closing', function () {
    LunchSubscription::factory()->create(['portions' => 2, 'street' => 'ул. Садовая 4']);
    $dish = $this->first->products->first()->name;
    $user = User::factory()->create();

    $page = fn () => Livewire::actingAs($user)->test(LunchDayPage::class)
        ->assertViewHas('summary', fn (array $summary) => $summary['portions'] === 2
            && $summary['total'] === 700.0
            && $summary['dishes'][$dish] === 2
            && count($summary['stops']) === 1
            && $summary['stops'][0]['slot'] === '12:00–12:30')
        ->assertSee('ул. Садовая 4');

    $page()->assertSee('количество может измениться');

    moscowTime('11:00');
    $this->artisan('lunch:close-day');
    $page()->assertSee('можно готовить');
});

it('manages combos and companies in the admin panel', function () {
    $this->actingAs(User::factory()->create());
    LunchSubscription::factory()->create();
    $products = Product::factory()->count(2)->create();

    Livewire::test(CreateLunchCombo::class)
        ->fillForm(['weekday' => 3, 'name' => 'Борщ', 'price' => 300, 'products' => $products->modelKeys()])
        ->call('create')
        ->assertHasNoFormErrors();
    expect(LunchCombo::query()->where('name', 'Борщ')->sole()->products)->toHaveCount(2);

    Livewire::test(CreateLunchCompany::class)
        ->fillForm(['name' => 'Ромашка', 'address' => 'пр. Мира 8', 'manager_phone' => '8 999 123-45-67', 'weekdays' => ['1', '3'], 'slot' => '13:00'])
        ->call('create')
        ->assertHasNoFormErrors();
    $company = LunchCompany::query()->sole();
    expect($company->manager_phone)->toBe('+79991234567');

    Livewire::test(EditLunchCompany::class, ['record' => $company->id])->assertSee($company->inviteUrl());
    Livewire::test(ListLunchCombos::class)->assertSee('Борщ');
    Livewire::test(ListLunchCompanies::class)->assertSee('Ромашка');
    Livewire::test(ListLunchSubscriptions::class)->assertSee('Активна');
});
