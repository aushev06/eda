<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs every minute until the first delivery slot is over rather than once at
// the cut-off, so a short outage at 11:00 does not cost anyone their lunch.
Schedule::command('lunch:close-day')
    ->everyMinute()
    ->timezone(config('lunch.timezone'))
    ->weekdays()
    ->between(config('lunch.cutoff'), '12:30')
    ->withoutOverlapping(5);
