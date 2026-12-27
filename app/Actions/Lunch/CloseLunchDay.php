<?php

namespace App\Actions\Lunch;

use App\Models\LunchDay;
use Carbon\CarbonImmutable;
use Throwable;

class CloseLunchDay
{
    public function __construct(
        protected ResolveLunchPortions $resolvePortions,
        protected CreateLunchOrder $createOrder,
    ) {}

    /**
     * Create the orders of the day. One broken portion must not leave the
     * others hungry, so failures are reported and the day stays open for the
     * next run, which only picks up the portions still without an order.
     *
     * @return array{created: int, failed: int}
     */
    public function handle(CarbonImmutable $date): array
    {
        $created = 0;
        $failed = 0;

        if (LunchDay::isClosed($date)) {
            return ['created' => 0, 'failed' => 0];
        }

        foreach ($this->resolvePortions->handle($date) as $portion) {
            try {
                if ($this->createOrder->handle($portion, $date)) {
                    $created++;
                }
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        if ($failed === 0) {
            LunchDay::create(['date' => $date->toDateString(), 'closed_at' => now()]);
        }

        return ['created' => $created, 'failed' => $failed];
    }
}
