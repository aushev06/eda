<?php

namespace App\Console\Commands;

use App\Actions\Lunch\CloseLunchDay;
use App\Support\LunchCalendar;
use Illuminate\Console\Command;

class CloseLunchDayCommand extends Command
{
    protected $signature = 'lunch:close-day';

    protected $description = 'После 11:00 создаёт заказы на сегодняшние обеды по подписке';

    public function handle(CloseLunchDay $action): int
    {
        $today = LunchCalendar::today();

        if (! LunchCalendar::isLocked($today)) {
            $this->info('Приём обедов на сегодня ещё открыт.');

            return self::SUCCESS;
        }

        $result = $action->handle($today);

        $this->info("Создано заказов: {$result['created']}, ошибок: {$result['failed']}.");

        return $result['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
