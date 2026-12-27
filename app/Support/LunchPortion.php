<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\LunchCombo;
use App\Models\LunchCompany;
use App\Models\LunchCompanyMember;
use App\Models\LunchSubscription;

/**
 * One person's lunch for a given day, before it becomes an order.
 */
readonly class LunchPortion
{
    /**
     * @param  array<string, string|null>  $address  Snapshot for the delivery_* columns of an order.
     */
    public function __construct(
        public LunchSubscription|LunchCompanyMember $recipient,
        public Customer $customer,
        public LunchCombo $combo,
        public int $quantity,
        public string $slot,
        public array $address,
        public ?LunchCompany $company = null,
    ) {}
}
